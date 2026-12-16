(() => {
    'use strict';

    document.querySelectorAll('[data-admin-drawer]').forEach(drawer => {
        if (typeof drawer.showModal === 'function') {
            drawer.removeAttribute('open');
            drawer.showModal();
        }
        drawer.addEventListener('cancel', event => {
            const closeLink = drawer.querySelector('[data-close-drawer]');
            if (closeLink) {
                event.preventDefault();
                location.assign(closeLink.href);
            }
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(form => {
        form.addEventListener('submit', event => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach(button => {
        button.addEventListener('click', () => {
            const input = button.closest('form').querySelector('[data-password]');
            const revealed = input.type === 'password';
            input.type = revealed ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(revealed));
            button.textContent = revealed ? 'Sembunyikan password' : 'Lihat password';
        });
    });

    document.querySelectorAll('[data-account-form]').forEach(form => {
        const role = form.querySelector('[data-role]');
        const area = form.querySelector('[data-assignment]');
        const teams = [...area.querySelectorAll('input')];
        const labels = {admin:'Admin', kepala:'Kepala Tim', manajemen:'Manajemen', petugas:'Petugas'};
        const help = {
            admin:'Akses seluruh halaman web dan kelola administrasi.',
            kepala:'Pantau dan tinjau laporan petugas pada tim yang ditugaskan.',
            manajemen:'Lihat ringkasan, rekap, dan laporan lintas tim.',
            petugas:'Kirim absensi dan laporan kegiatan melalui Android.',
        };
        const renderRole = () => {
            const single = role.value === 'petugas';
            area.hidden = !single && role.value !== 'kepala';
            if (single && teams.filter(input => input.checked).length > 1) {
                teams.forEach(input => { input.checked = false; });
            }
            teams.forEach(input => {
                input.disabled = area.hidden;
                input.type = single ? 'radio' : 'checkbox';
            });
            form.querySelector('[data-role-help]').textContent = help[role.value];
            area.querySelector('[data-team-help]').textContent = single ? 'Pilih tepat satu tim.' : 'Pilih minimal satu tim.';
        };
        role.addEventListener('change', renderRole);
        form.addEventListener('submit', event => {
            const selected = teams.filter(input => !input.disabled && input.checked);
            if (!area.hidden && selected.length === 0) {
                event.preventDefault();
                window.alert('Pilih tim untuk peran '+labels[role.value]+'.');
                teams[0]?.focus();
                return;
            }
            if (!form.dataset.originalRole) return;
            const originalIds = form.dataset.originalTeams.split(',').filter(Boolean).sort().join(',');
            const ids = selected.map(input => input.value).sort().join(',');
            const active = form.querySelector('input[type=checkbox][name=active]');
            const activeValue = active ? String(Number(active.checked)) : form.dataset.originalActive;
            const changes = [];
            if (role.value !== form.dataset.originalRole) {
                changes.push('Peran: '+labels[form.dataset.originalRole]+' → '+labels[role.value]);
            }
            if (ids !== originalIds) {
                changes.push('Tim: '+(selected.map(input=>input.parentElement.textContent.trim()).join(', ')||'—'));
            }
            if (activeValue !== form.dataset.originalActive) {
                changes.push('Status: '+(activeValue==='1'?'Aktif':'Nonaktif'));
            }
            if (changes.length && !window.confirm(changes.join('\n')+'\n\nToken perangkat akun ini akan dicabut. Simpan perubahan akses?')) {
                event.preventDefault();
            }
        });
        renderRole();
    });

    function setOptions(select, values, selected, emptyLabel, preserveMissing = false) {
        const options = [new Option(emptyLabel, '')];
        values.forEach(([value,label]) => options.push(new Option(label,value)));
        if (preserveMissing && selected && !values.some(([value])=>value===selected)) {
            options.push(new Option('Tidak tersedia: '+selected, selected));
        }
        select.replaceChildren(...options);
        select.value = [...select.options].some(option=>option.value===selected) ? selected : '';
    }

    document.querySelectorAll('[data-form-editor]').forEach(form => {
        const list = form.querySelector('[data-field-list]');
        const preview = document.querySelector('[data-form-preview]');
        const message = form.querySelector('[data-editor-error]');
        const kinds = {text:'Teks', number:'Angka', choice:'Pilihan', time:'Waktu', evidence:'Foto atau PDF'};
        const answers = new Map();
        const rows = () => [...list.querySelectorAll('[data-editor-field]')];

        const dataOf = row => {
            const key = row.querySelector('[data-field-key]');
            const required = row.querySelector('[data-field-required]');
            const type = row.querySelector('[data-field-type]').value;
            const text = row.querySelector('[data-field-options]')?.value ?? '';
            return {
                key: key.value.trim(),
                label: row.querySelector('[data-field-label]').value.trim(),
                required: required.type==='hidden' || required.checked,
                type,
                options: type==='choice' ? text.split(/\r?\n/).map(line=>line.trim()).filter(Boolean) : [],
                when: row.querySelector('[data-field-when]')?.value ?? '',
                value: row.querySelector('[data-field-value]')?.value ?? '',
            };
        };

        function fillKey(row, listRows) {
            const control = row.querySelector('[data-field-key]');
            if (control.readOnly || (control.value && control.dataset.autofill !== control.value)) return;
            const label = row.querySelector('[data-field-label]').value.trim();
            if (!label) return;
            const slug = label.toLowerCase().normalize('NFKD')
                .replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g,'_').replace(/^_+|_+$/g,'');
            const base = (/^[a-z]/.test(slug) ? slug : 'kolom_'+slug).slice(0,33);
            const used = new Set(listRows.filter(item=>item!==row).map(item=>item.querySelector('[data-field-key]').value));
            let key = base;
            let n = 2;
            while (used.has(key)) key=base+'_'+n++;
            control.value=key;
            control.dataset.autofill=key;
        }

        function previewField(field) {
            const box = document.createElement('div');
            box.className = 'bpr-preview-control';
            const label = document.createElement('label');
            label.textContent = (field.label || 'Kolom baru')+(field.required?' *':'');
            const input = document.createElement(field.type==='choice'?'select':'input');
            if (field.type==='choice') {
                setOptions(input,field.options.map(option=>[option,option]),answers.get(field.key),'Pilih jawaban');
                input.addEventListener('change',()=>{
                    answers.set(field.key,input.value);
                    const focusIndex=[...preview.children].indexOf(box);
                    renderPreview();
                    preview.children[focusIndex]?.querySelector('select')?.focus();
                });
            } else if(field.type==='evidence') {
                const hint = document.createElement('p');
                hint.className = 'bpr-muted';
                hint.textContent = 'Foto atau PDF · Maksimal 5 MB';
                box.append(label,hint);
                return box;
            } else {
                input.type = field.type;
                if(field.type==='text')input.placeholder='Isi jawaban';
            }
            label.append(input);
            box.append(label);
            return box;
        }

        function renderPreview() {
            if (!preview) return;
            const visibleChoices = new Map();
            const controls = [];
            for (const row of rows()) {
                const field = dataOf(row);
                if (field.when && visibleChoices.get(field.when)!==field.value) continue;
                controls.push(previewField(field));
                if (field.type==='choice' && field.options.includes(answers.get(field.key))) {
                    visibleChoices.set(field.key,answers.get(field.key));
                }
            }
            preview.replaceChildren(...controls);
        }

        function refresh() {
            const ordered = rows();
            const earlier = [];
            ordered.forEach((row,index)=>{
                fillKey(row,ordered);
                const before = dataOf(row);
                row.querySelector('[data-field-index]').textContent = index+1;
                row.querySelector('[data-field-title]').textContent = before.label || 'Kolom baru';
                row.querySelector('[data-field-meta]').textContent = kinds[before.type]+(before.required?' · Wajib':' · Opsional');
                const up = row.querySelector('[data-editor-action=up]');
                const down = row.querySelector('[data-editor-action=down]');
                up.disabled = index===0;
                down.disabled = index===ordered.length-1;
                const options = row.querySelector('[data-option-wrap]');
                if (options) options.hidden = before.type!=='choice';
                const when = row.querySelector('[data-field-when]');
                const value = row.querySelector('[data-field-value]');
                if(when && value) {
                    const selected = when.dataset.current ?? before.when;
                    const selection = value.dataset.current ?? before.value;
                    delete when.dataset.current;
                    delete value.dataset.current;
                    setOptions(when,earlier.map(field=>[field.key,field.label||field.key]),selected,'Selalu tampil',true);
                    const condition = earlier.find(field=>field.key===when.value);
                    setOptions(value,(condition?.options??[]).map(option=>[option,option]),selection,'Pilih jawaban',true);
                    row.querySelector('[data-condition-wrap]').hidden = !when.value;
                    value.required = Boolean(when.value);
                    value.disabled = !when.value;
                }
                if(before.type==='choice' && before.key) earlier.push(before);
            });
            renderPreview();
        }

        form.addEventListener('invalid', event => {
            const row=event.target.closest('[data-editor-field]');
            if(row) row.open=true;
        },true);
        form.addEventListener('input',event=>{
            if(event.target.matches('[data-field-label],[data-field-key],[data-field-options]')) refresh();
        });
        form.addEventListener('change',event=>{
            if(event.target.matches('[data-field-type],[data-field-required],[data-field-when],[data-field-value]')) {
                if(event.target.matches('[data-field-when]')) {
                    const choice = event.target.closest('[data-editor-field]').querySelector('[data-field-value]');
                    choice.dataset.current = '';
                }
                refresh();
            }
        });
        form.addEventListener('click',event=>{
            const button=event.target.closest('[data-editor-action]');
            if(!button) return;
            const action=button.dataset.editorAction;
            const row=button.closest('[data-editor-field]');
            if(action==='add' && rows().length<45) {
                list.append(form.querySelector('[data-new-field]').content.cloneNode(true));
                list.lastElementChild.open=true;
                list.lastElementChild.querySelector('[data-field-label]').focus();
            } else if(action==='remove' && row) {
                if(!window.confirm('Hapus kolom ini dari rancangan formulir?'))return;
                row.remove();
            } else if(action==='up' && row?.previousElementSibling) {
                list.insertBefore(row,row.previousElementSibling);
            } else if(action==='down' && row?.nextElementSibling) {
                list.insertBefore(row.nextElementSibling,row);
            }
            refresh();
        });

        form.addEventListener('submit',event=>{
            refresh();
            const ordered = rows();
            const keys = new Set();
            const previousChoices = new Map();
            let evidence = 0;
            let issue = '';
            ordered.forEach((row,index)=>{
                row.querySelectorAll('[name]').forEach(control=>{
                    control.name = control.name.replace(/^fields\[[^\]]+\]/,'fields['+index+']');
                });
                if(issue) return;
                const field = dataOf(row);
                if(!field.label || !/^[a-z][a-z0-9_]{0,39}$/.test(field.key) || keys.has(field.key)) {
                    issue = 'Lengkapi label dan kunci data unik di setiap kolom.';
                } else if(field.type==='choice' && (field.options.length===0 || new Set(field.options).size!==field.options.length)) {
                    issue = 'Isi pilihan jawaban dan pastikan setiap opsi unik.';
                } else if(field.when && !previousChoices.get(field.when)?.includes(field.value)) {
                    issue = 'Syarat tampil harus merujuk kolom pilihan sebelumnya dan jawaban yang tersedia.';
                } else if(field.type==='evidence' && ++evidence>1) {
                    issue = 'Setiap formulir memuat maksimal satu kolom bukti.';
                }
                keys.add(field.key);
                if(field.type==='choice')previousChoices.set(field.key,field.options);
                if(issue)row.open=true;
            });
            message.textContent=issue;
            message.hidden=!issue;
            if(issue || (event.submitter?.value==='publish' && !window.confirm('Terbitkan versi ini untuk petugas?'))) {
                event.preventDefault();
            }
        });

        refresh();
    });
})();
