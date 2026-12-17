(() => {
    'use strict';

    const token = document.querySelector('meta[name="csrf-token"]')?.content;
    const toast = document.querySelector('[data-portal-toast]');
    const jpegMax = 1500 * 1024;

    function status(element, message, error = false) {
        element.hidden = !message;
        element.textContent = message;
        element.classList.toggle('is-error', error);
    }

    try {
        const message = sessionStorage.getItem('bpr-portal-notice');
        if (message && toast) status(toast, message);
        sessionStorage.removeItem('bpr-portal-notice');
    } catch (_) {
        // The page still works if the browser disables session storage.
    }

    function go(url, message) {
        try { sessionStorage.setItem('bpr-portal-notice', message); } catch (_) {}
        location.assign(url);
    }

    async function post(url, body, key) {
        const headers = {Accept: 'application/json', 'X-CSRF-TOKEN': token};
        if (key) headers['Idempotency-Key'] = key;
        const abort = new AbortController();
        const timer = setTimeout(() => abort.abort(), 35000);
        try {
            const response = await fetch(url, {method: 'POST', body, headers, credentials: 'same-origin', signal: abort.signal});
            const data = await response.json().catch(() => null);
            if (response.ok && data) return data;
            const errors = Object.values(data?.errors ?? {}).flat();
            let message = errors[0] || data?.message || 'Server belum dapat mengonfirmasi pengiriman.';
            if (response.status === 401 || response.status === 419) {
                message = 'Sesi telah berakhir. Masuk kembali untuk melanjutkan.';
            } else if (message === 'FORM_VERSION_STALE') {
                message = 'Formulir telah diperbarui. Salin isian yang diperlukan sebelum membuka kembali formulir.';
            }
            throw Object.assign(new Error(message), {
                retry: response.status === 429 || response.status >= 500 || response.ok,
                httpStatus: response.status,
            });
        } catch (error) {
            if ('retry' in error) throw error;
            throw Object.assign(new Error('Pengiriman belum terkonfirmasi. Periksa jaringan lalu coba lagi.'), {retry: true});
        } finally {
            clearTimeout(timer);
        }
    }

    document.querySelectorAll('[data-conditional]').forEach(form => {
        const fields = [...form.querySelectorAll('[data-field]')];
        const update = () => {
            const values = new Map();
            fields.forEach(field => {
                const control = field.querySelector('input, select, textarea');
                const visible = !field.dataset.when || values.get(field.dataset.when) === field.dataset.value;
                field.hidden = !visible;
                control.disabled = !visible;
                control.required = visible && field.dataset.required === '1';
                if (visible) values.set(field.dataset.field, control.value);
            });
        };
        form.addEventListener('change', update);
        update();
    });

    document.querySelectorAll('[data-send]').forEach(form => {
        const button = form.querySelector('[type="submit"]');
        const caption = button.textContent;
        const message = form.querySelector('[data-form-message]');
        let pending = null;
        let locked = [];
        const release = () => {
            locked.forEach(control => { control.disabled = false; });
            locked = [];
        };
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (button.disabled) return;
            if (!pending) {
                pending = new FormData(form);
                locked = [...form.querySelectorAll('input, select, textarea, button[type="button"]')]
                    .filter(control => !control.disabled && control.type !== 'hidden');
                locked.forEach(control => { control.disabled = true; });
            }
            button.disabled = true;
            status(message, 'Mengirim…');
            try {
                await post(form.action, pending, form.dataset.key);
                go(form.dataset.done, form.dataset.success);
                return;
            } catch (error) {
                if (!error.retry) {
                    pending = null;
                    release();
                }
                status(message, error.message, true);
                button.textContent = pending ? 'Coba kirim lagi' : caption;
                button.disabled = false;
            }
        });
    });

    document.querySelectorAll('[data-atk]').forEach(form => {
        const lines = form.querySelector('[data-atk-items]');
        const add = form.querySelector('[data-atk-add]');
        const template = lines.firstElementChild.cloneNode(true);
        let index = 1;
        add.addEventListener('click', () => {
            if (lines.children.length >= 30) return;
            const row = template.cloneNode(true);
            row.querySelector('select').name = 'items[' + index + '][item_id]';
            row.querySelector('input').name = 'items[' + index + '][quantity]';
            row.querySelector('[data-atk-remove]').hidden = false;
            index++;
            lines.append(row);
            row.querySelector('select').focus();
        });
        lines.addEventListener('click', event => {
            if (event.target.matches('[data-atk-remove]')) event.target.closest('[data-atk-line]').remove();
        });
    });

    function preciseLocation() {
        return new Promise((resolve, reject) => {
            if (!navigator.geolocation) {
                reject(new Error('Lokasi memerlukan HTTPS dan izin lokasi Safari.'));
                return;
            }
            let watch;
            const finish = (value, error) => {
                clearTimeout(timer);
                if (watch !== undefined) navigator.geolocation.clearWatch(watch);
                if (error) reject(error); else resolve(value);
            };
            const timer = setTimeout(() => finish(null, new Error('Akurasi lokasi belum mencapai 100 meter. Coba di area terbuka.')), 18000);
            watch = navigator.geolocation.watchPosition(position => {
                const accuracy = position.coords.accuracy;
                if (accuracy > 0 && accuracy <= 100 && Math.abs(Date.now() - position.timestamp) <= 25000) {
                    finish(position);
                }
            }, error => finish(null, new Error(error.code === 1
                ? 'Izinkan lokasi dan aktifkan Lokasi Presisi di iPhone.' : 'Lokasi belum tersedia. Coba di area terbuka.')),
            {enableHighAccuracy: true, maximumAge: 0, timeout: 16000});
        });
    }

    const jpeg = (canvas, quality) => new Promise((resolve, reject) => {
        canvas.toBlob(blob => blob ? resolve(blob) : reject(new Error('Foto tidak dapat disiapkan.')), 'image/jpeg', quality);
    });

    const clock = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Makassar', day: '2-digit', month: 'short', year: 'numeric',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false,
    });

    document.querySelectorAll('[data-attendance]').forEach(section => {
        const config = section.dataset;
        const open = section.querySelector('[data-camera-open]');
        const panel = section.querySelector('[data-camera-panel]');
        const video = section.querySelector('[data-camera-video]');
        const photo = section.querySelector('[data-camera-photo]');
        const take = section.querySelector('[data-camera-take]');
        const send = section.querySelector('[data-camera-send]');
        const close = section.querySelector('[data-camera-close]');
        const message = section.querySelector('[data-camera-message]');
        let stream = null;
        let preview = null;
        let captured = null;
        let grant = null;
        let uncertain = false;

        function stop() {
            stream?.getTracks().forEach(track => track.stop());
            stream = null;
            video.srcObject = null;
            video.hidden = true;
        }

        function reset() {
            stop();
            if (preview) URL.revokeObjectURL(preview);
            preview = null;
            photo.removeAttribute('src');
            photo.hidden = true;
            panel.hidden = true;
            take.hidden = true;
            send.hidden = true;
            send.textContent = 'Kirim foto';
            send.disabled = false;
            captured = null;
            grant = null;
            open.hidden = false;
            open.disabled = false;
            close.textContent = 'Batal';
            status(message, '');
        }

        addEventListener('pagehide', stop);
        close.addEventListener('click', () => {
            if (uncertain) location.reload(); else reset();
        });
        open.addEventListener('click', async () => {
            open.disabled = true;
            status(message, 'Membuka kamera…');
            try {
                if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
                    throw new Error('Buka portal melalui HTTPS di Safari untuk memakai kamera.');
                }
                stream = await navigator.mediaDevices.getUserMedia({
                    audio: false, video: {facingMode: {ideal: config.face === '1' ? 'user' : 'environment'}},
                });
                video.srcObject = stream;
                panel.hidden = false;
                video.hidden = false;
                await video.play();
                open.hidden = true;
                take.hidden = false;
                status(message, 'Arahkan kamera sebelum mengambil foto.');
            } catch (error) {
                stop();
                panel.hidden = true;
                open.disabled = false;
                status(message, error.name === 'NotAllowedError' ? 'Izinkan kamera untuk situs ini di Safari.' : error.message, true);
            }
        });

        take.addEventListener('click', async () => {
            take.disabled = close.disabled = true;
            status(message, 'Mencari posisi GPS dengan akurasi hingga 100 meter…');
            try {
                const position = await preciseLocation();
                if (!video.videoWidth || !video.videoHeight || !stream) throw new Error('Kamera belum siap. Buka ulang kamera.');
                const time = new Date();
                const canvas = document.createElement('canvas');
                const ratio = Math.min(1, 1280 / Math.max(video.videoWidth, video.videoHeight));
                canvas.width = Math.round(video.videoWidth * ratio);
                canvas.height = Math.round(video.videoHeight * ratio);
                const ctx = canvas.getContext('2d');
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const face = config.face === '1' ? await jpeg(canvas, .88) : null;
                const {latitude, longitude, accuracy} = position.coords;
                const font = Math.max(14, Math.round(canvas.width / 44));
                ctx.fillStyle = 'rgba(10, 24, 39, .84)';
                ctx.fillRect(0, canvas.height - font * 3, canvas.width, font * 3);
                ctx.fillStyle = '#fff';
                ctx.font = font + 'px sans-serif';
                ctx.fillText(clock.format(time) + ' WITA', font / 2, canvas.height - font * 1.7, canvas.width - font);
                ctx.fillText(latitude.toFixed(5) + ', ' + longitude.toFixed(5) + ' · ±' + Math.round(accuracy) + ' m',
                    font / 2, canvas.height - font * .5, canvas.width - font);
                let blob = await jpeg(canvas, .85);
                if (blob.size > jpegMax) blob = await jpeg(canvas, .65);
                if (blob.size > jpegMax) throw new Error('Ukuran foto terlalu besar. Ambil foto ulang.');
                captured = {blob, face, meta: {
                    source: 'camera', captured_at: time.toISOString(), lat: latitude, lon: longitude,
                    accuracy, fix_at: new Date(position.timestamp).toISOString(),
                }};
                stop();
                preview = URL.createObjectURL(blob);
                photo.src = preview;
                photo.hidden = false;
                take.hidden = true;
                send.hidden = false;
                close.textContent = 'Ambil ulang';
                status(message, 'Periksa foto sebelum mengirim.');
            } catch (error) {
                status(message, error.message, true);
            } finally {
                take.disabled = close.disabled = false;
            }
        });

        function metadata() {
            const body = new FormData();
            body.append('action', config.action);
            body.append('work_date', config.date);
            body.append('attendance_version', config.version);
            return body;
        }

        send.addEventListener('click', async () => {
            if (!captured || send.disabled) return;
            send.disabled = close.disabled = true;
            status(message, 'Mengirim foto…');
            try {
                if (captured.face && !grant) {
                    const check = metadata();
                    check.append('face', captured.face, 'wajah.jpg');
                    grant = (await post(config.faceUrl, check)).face_grant;
                }
                const body = metadata();
                if (grant) body.append('face_grant', grant);
                body.append('capture', JSON.stringify(captured.meta));
                body.append('photo', captured.blob, 'istirahat.jpg');
                await post(config.attendanceUrl, body, config.key);
                go(location.href, 'Istirahat sudah tercatat.');
                return;
            } catch (error) {
                uncertain = error.retry || error.httpStatus === 409;
                send.textContent = error.retry ? 'Coba kirim lagi' : 'Kirim foto';
                close.textContent = uncertain ? 'Muat ulang status' : 'Ambil ulang';
                status(message, error.message, true);
                send.disabled = error.httpStatus === 409;
                close.disabled = false;
            }
        });
    });
})();
