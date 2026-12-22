(() => {
    'use strict';

    const phone = document.querySelector('#phone');
    const {login} = phone.dataset;
    const base = phone.dataset.base.replace(/\/$/, '');
    const officer = base + ':' + phone.dataset.officer;
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    const modeKey = 'bpr-petugas-mode-' + officer;
    const witaDay = new Intl.DateTimeFormat('sv-SE', {timeZone: 'Asia/Makassar'});
    const pending = new Map();
    let currentDraft;
    let openingDatabase;
    let breakPending;

    function getMode() {
        try { return localStorage.getItem(modeKey) === 'dark' ? 'dark' : 'light'; }
        catch (_) { return 'light'; }
    }

    function setMode(mode) {
        document.documentElement.dataset.appearance = mode;
        document.querySelector('meta[name="theme-color"]').content = mode === 'dark' ? '#131e2a' : '#f2f5f8';
        try { localStorage.setItem(modeKey, mode); } catch (_) { /* session only */ }
        return mode;
    }

    function setHeight() {
        const viewport = window.visualViewport;
        if (viewport?.scale === 1) phone.style.setProperty('--portal-height', viewport.height + 'px');
    }

    async function request(path, {method = 'GET', body, key, query, blob = false} = {}) {
        const url = new URL(base + '/' + path, location.origin);
        for (const [name, value] of Object.entries(query ?? {})) {
            if (value != null && value !== '') url.searchParams.append(name, value);
        }
        const headers = {Accept: 'application/json'};
        if (method !== 'GET') headers['X-CSRF-TOKEN'] = csrf;
        if (key) headers['Idempotency-Key'] = key;
        if (body && !(body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 35000);
        try {
            const response = await fetch(url, {method, headers, body, credentials: 'same-origin', signal: controller.signal});
            if (response.ok && blob) return response.blob();
            const data = await response.json().catch(() => null);
            if (response.ok && data) return data;
            const expired = [401, 419].includes(response.status) || response.redirected;
            const message = expired
                ? 'Sesi telah berakhir. Masuk kembali untuk melanjutkan.'
                : Object.values(data?.errors ?? {}).flat()[0] || data?.message || 'Server belum mengonfirmasi permintaan.';
            if (expired) location.assign(login);
            throw Object.assign(new Error(message), {
                status: response.status, retry: response.status === 429 || response.status >= 500 || response.ok,
            });
        } catch (error) {
            if ('retry' in error) throw error;
            throw Object.assign(new Error('Periksa koneksi, lalu coba lagi.'), {retry: true});
        } finally {
            clearTimeout(timer);
        }
    }

    async function all(path, query = {}) {
        const first = await request(path, {query});
        const rows = [...first.data];
        for (let page = 2; page <= first.meta.last_page; page++) {
            rows.push(...(await request(path, {query: {...query, page}})).data);
        }
        return rows;
    }

    function db() {
        openingDatabase ??= new Promise((resolve, reject) => {
            const open = indexedDB.open('bpr-petugas-web', 1);
            open.onupgradeneeded = () => {
                const store = open.result.createObjectStore('drafts', {keyPath: ['officer', 'id']});
                store.createIndex('officer', 'officer');
            };
            open.onsuccess = () => resolve(open.result);
            open.onerror = () => reject(new Error('Penyimpanan draf di browser tidak tersedia.'));
            open.onblocked = () => reject(new Error('Tutup tab aplikasi lain untuk memakai penyimpanan draf.'));
        });
        return openingDatabase;
    }

    async function drafts(mode, action) {
        const database = await db();
        return new Promise((resolve, reject) => {
            const transaction = database.transaction('drafts', mode);
            const operation = action(transaction.objectStore('drafts'));
            transaction.oncomplete = () => resolve(operation.result);
            transaction.onabort = () => reject(new Error('Draf tidak dapat disimpan. Periksa ruang penyimpanan browser.'));
        });
    }

    const save = draft => drafts('readwrite', store => store.put(draft));
    const stored = id => drafts('readonly', store => store.get([officer, id]));
    const list = () => drafts('readonly', store => store.index('officer').getAll(officer));
    const remove = id => drafts('readwrite', store => store.delete([officer, id]));
    const urlId = value => {
        if (typeof value !== 'string' || !/^[0-9A-HJKMNP-TV-Z]{26}$/i.test(value)) throw new Error('Data yang dipilih tidak valid.');
        return value;
    };
    const uuid = () => crypto.randomUUID();

    function chooseFile(kind) {
        return new Promise(resolve => {
            const input = document.createElement('input');
            input.type = 'file';
            input.accept = kind === 'pdf' ? 'application/pdf,.pdf' : 'image/jpeg,image/png,image/heic,image/heif,.heic,.heif';
            input.hidden = true;
            const done = file => { input.remove(); resolve(file); };
            input.addEventListener('change', () => done(input.files[0] ?? null), {once: true});
            input.addEventListener('cancel', () => done(null), {once: true});
            document.body.append(input);
            input.click();
        });
    }

    async function compatibleImage(file) {
        if (['image/jpeg', 'image/png'].includes(file.type)) return file;
        const image = new Image();
        const url = URL.createObjectURL(file);
        try {
            image.src = url;
            await image.decode();
            const canvas = document.createElement('canvas');
            const ratio = Math.min(1, 1800 / Math.max(image.naturalWidth, image.naturalHeight));
            canvas.width = Math.round(image.naturalWidth * ratio);
            canvas.height = Math.round(image.naturalHeight * ratio);
            canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', .87));
            if (!blob) throw new Error();
            return new File([blob], 'foto-kegiatan.jpg', {type: 'image/jpeg'});
        } catch (_) {
            throw new Error('Foto ini tidak dapat dibaca. Pilih JPEG atau PNG, atau gunakan tombol Kamera.');
        } finally {
            URL.revokeObjectURL(url);
        }
    }

    function formView(draft) {
        const {id, date, form, values, pendingKey, reportId, file, filename, capture} = draft;
        return {id, date, form, values, pending: Boolean(pendingKey), revision: Boolean(reportId),
            ...(file ? {proof: {name: filename, capture}} : {})};
    }

    async function revision(id) {
        const info = await request('data/laporan/' + urlId(id) + '/revisi');
        const {report, form} = info;
        const existing = await stored(report.client_draft_id).catch(() => null);
        if (existing?.reportId === id && existing.version === report.version) {
            currentDraft = existing;
            return formView(currentDraft);
        }
        const last = report.revisions[0];
        const draft = {officer, id: report.client_draft_id, reportId: id, version: report.version,
            date: report.work_date, form, values: last.payload};
        if (last.file_id && form.fields.some(field => field.type === 'evidence')) {
            draft.file = await request('bukti/' + urlId(last.file_id), {blob: true});
            draft.filename = last.mime === 'application/pdf' ? 'bukti.pdf' : last.mime === 'image/png' ? 'bukti.png' : 'bukti.jpg';
            draft.capture = last.capture;
        }
        currentDraft = draft;
        return formView(draft);
    }

    async function openForm({type, id}) {
        currentDraft = id ? await stored(id) : {
            officer, id: uuid(), date: witaDay.format(new Date()), values: {},
            form: await request('data/formulir/' + urlId(type)),
        };
        if (!currentDraft) throw new Error('Draf tidak ditemukan.');
        return formView(currentDraft);
    }

    function visiblePayload(form, values) {
        const payload = Object.create(null);
        let includeEvidence = false;
        for (const field of form.fields) {
            if (field.when && payload[field.when] !== field.value) continue;
            if (field.type === 'evidence') includeEvidence = true;
            else if (Object.prototype.hasOwnProperty.call(values, field.key)) payload[field.key] = values[field.key];
        }
        return {payload, includeEvidence};
    }

    async function editForm(action, input) {
        const draft = currentDraft;
        if (!draft || draft.id !== input.id) throw new Error('Buka kembali formulir untuk melanjutkan.');
        if (draft.pendingKey && action !== 'form-submit') throw new Error('Selesaikan pengiriman sebelumnya terlebih dahulu.');
        if (!draft.pendingKey) {
            draft.values = input.values;
            if (!draft.reportId) draft.date = input.date;
        }
        if (action === 'form-submit') return submitReport(draft);
        if (action === 'form-file') {
            if (input.kind === 'camera') {
                const shot = await window.portalCamera.open({label: draft.form.label, clock: clockOffset});
                if (shot) Object.assign(draft, {file: shot.blob, filename: 'foto-kegiatan.jpg', capture: shot.meta});
            } else if (['pdf', 'gallery'].includes(input.kind)) {
                const chosen = await chooseFile(input.kind);
                if (chosen) {
                    if (input.kind === 'pdf' && !/\.pdf$/i.test(chosen.name) && chosen.type !== 'application/pdf') {
                        throw new Error('Pilih dokumen PDF.');
                    }
                    const file = input.kind === 'pdf' ? chosen : await compatibleImage(chosen);
                    if (file.size > 5 * 1024 * 1024) throw new Error('Ukuran bukti maksimal 5 MB.');
                    Object.assign(draft, {file, filename: file.name, capture: {source: input.kind}});
                }
            }
        } else if (action === 'form-remove') {
            delete draft.file;
            delete draft.filename;
            delete draft.capture;
        }
        try {
            await save(draft);
        } catch (error) {
            if (action === 'form-save') throw error;
            // Camera and file selection can still be used for a direct submission.
            return {...formView(draft), localOnly: true};
        }
        return formView(draft);
    }

    async function migrateDraft(draft) {
        const previous = draft.form;
        const next = draft.reportId
            ? (await request('data/laporan/' + urlId(draft.reportId) + '/revisi')).form
            : await request('data/formulir/' + urlId(previous.type_id));
        const compatible = next.fields.filter(field => previous.fields.some(old => old.key === field.key && old.type === field.type));
        draft.values = Object.fromEntries(compatible
            .filter(field => draft.values[field.key] != null && (field.type !== 'choice' || field.options.includes(draft.values[field.key])))
            .map(field => [field.key, draft.values[field.key]]));
        draft.form = next;
    }

    async function submitReport(draft) {
        const data = new FormData();
        const {payload, includeEvidence} = visiblePayload(draft.form, draft.values);
        data.set('client_draft_id', draft.id);
        data.set('work_date', draft.date);
        data.set('type_id', draft.form.type_id);
        data.set('form_version_id', draft.form.id);
        data.set('payload', JSON.stringify(payload));
        if (draft.reportId) data.set('version', draft.version);
        if (includeEvidence && draft.file) {
            data.set('evidence', draft.file, draft.filename);
            if (draft.capture) data.set('capture', JSON.stringify(draft.capture));
        }
        draft.pendingKey ??= uuid();
        await save(draft).catch(() => {});
        let report;
        try {
            const path = draft.reportId ? 'laporan/' + urlId(draft.reportId) + '/revisi' : 'kegiatan/kirim';
            report = await request(path, {method: 'POST', key: draft.pendingKey, body: data});
        } catch (error) {
            if (!error.retry) {
                delete draft.pendingKey;
                if (error.message === 'FORM_VERSION_STALE') {
                    try {
                        await migrateDraft(draft);
                        error.message = 'Versi formulir diperbarui. Periksa isian sebelum mengirim ulang.';
                    } catch (refreshError) {
                        error.message = refreshError.message;
                    }
                }
                await save(draft).catch(() => {});
            }
            return {form: formView(draft), error: error.message};
        }
        currentDraft = null;
        await remove(draft.id).catch(() => {});
        return {report};
    }

    async function clockOffset() {
        const begin = Date.now();
        const clock = await request('data/jam');
        const elapsed = Date.now() - begin;
        const instant = Date.parse(clock.utc);
        return Number.isFinite(instant) && elapsed < 5000 ? instant - (begin + elapsed / 2) : null;
    }

    async function submitBreak(record) {
        const {attendance, expected, key, photo} = record;
        const data = new FormData();
        data.set('action', expected);
        data.set('work_date', attendance.work_date);
        data.set('attendance_version', attendance.version);
        if (photo.face && !record.grant) {
            data.set('face', photo.face, 'wajah.jpg');
            const reply = await request('istirahat/wajah', {method: 'POST', body: data});
            record.grant = reply.face_grant;
            data.delete('face');
        }
        if (record.grant) data.set('face_grant', record.grant);
        data.set('capture', JSON.stringify(photo.meta));
        data.set('photo', photo.blob, 'istirahat.jpg');
        const send = () => request('istirahat', {method: 'POST', body: data, key});
        try {
            return await send();
        } catch (error) {
            if (!error.retry || (error.status != null && ![502, 504].includes(error.status))) throw error;
            await new Promise(resolve => setTimeout(resolve, 500 + Math.random() * 500));
            return send();
        }
    }

    async function sendBreak(record) {
        try {
            await submitBreak(record);
            breakPending = null;
            return true;
        } catch (error) {
            breakPending = error.retry ? record : null;
            throw error;
        }
    }

    async function breakCamera({expected}) {
        if (breakPending) return sendBreak(breakPending);
        const {attendance} = await request('data/hari');
        if (!expected || attendance.available[0] !== expected) throw new Error('Status istirahat berubah. Muat ulang.');
        const key = uuid();
        let record;
        return window.portalCamera.open({
            label: expected === 'break_start' ? 'Mulai istirahat' : 'Selesai istirahat',
            attendance: true, faceRequired: attendance.face_required, clock: clockOffset,
            usePhoto: photo => {
                if (record?.photo !== photo) record = {attendance, expected, key: record ? uuid() : key, photo};
                return sendBreak(record);
            },
        });
    }

    async function sendPending(path, body) {
        if (!pending.has(path)) pending.set(path, {body, key: uuid()});
        const data = pending.get(path);
        try {
            const result = await request(path, {method: 'POST', ...data});
            pending.delete(path);
            return result;
        } catch (error) {
            if (!error.retry) pending.delete(path);
            throw error;
        }
    }

    async function catalog() {
        const [forms, disk] = await Promise.all([
            request('data/formulir'),
            list().catch(() => null),
        ]);
        return {forms: forms.data.map(({id, label}) => ({type_id: id, label})),
            drafts: (disk ?? []).map(formView),
            error: disk === null ? 'Penyimpanan draf di browser tidak tersedia.' : null};
    }

    async function history(date) {
        const query = {from: date, to: date};
        const [sessions, reports] = await Promise.all([
            all('data/istirahat', query), all('data/laporan', query),
        ]);
        return {sessions, reports};
    }

    async function logout() {
        await request('keluar', {method: 'POST'});
        await drafts('readwrite', store => {
            const cursor = store.index('officer').openCursor(IDBKeyRange.only(officer));
            cursor.onsuccess = () => {
                const row = cursor.result;
                if (!row) return;
                row.delete();
                row.continue();
            };
            return cursor;
        }).catch(() => {});
        location.replace(login);
    }

    const actions = {
        identify: () => request('data/profil'),
        home: async () => ({...await request('data/hari'), pending: Boolean(breakPending)}),
        month: ({date}) => all('data/istirahat', {from: date.slice(0, 7) + '-01', to: date}),
        catalog,
        history: ({date}) => history(date),
        atk: async ({status}) => {
            const [items, requests] = await Promise.all([all('data/barang'), request('data/pengajuan', {query: {status}})]);
            return {items, requests, pending: pending.has('atk')};
        },
        'atk-page': query => request('data/pengajuan', {query}),
        report: ({id}) => request('data/laporan/' + urlId(id)),
        proof: async ({id}) => {
            const blob = await request('data/foto/' + urlId(id), {blob: true});
            if (!['image/jpeg', 'image/png'].includes(blob.type)) throw new Error('Foto bukti tidak dapat dibuka.');
            return URL.createObjectURL(blob);
        },
        logout,
        break: breakCamera,
        'set-appearance': ({mode}) => setMode(mode),
        'atk-submit': data => sendPending('atk', data),
        'form-open': openForm,
        'form-revise': ({id}) => revision(id),
        'form-file': args => editForm('form-file', args),
        'form-remove': args => editForm('form-remove', args),
        'form-save': args => editForm('form-save', args),
        'form-submit': args => editForm('form-submit', args),
    };

    setMode(getMode());
    setHeight();
    window.visualViewport?.addEventListener('resize', setHeight);
    // A restored page can otherwise keep showing the previous account after logout.
    addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
    window.officerWeb = {call: async (action, data) => actions[action]?.(data), base, screen: phone.dataset.screen, selected: phone.dataset.selected};
})();
