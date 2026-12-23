(() => {
    const recap = document.querySelector('.bpr-break-recap');
    if (!recap) return;

    const filters = recap.querySelector('#break-filters');
    const period = recap.querySelector('#break-period-menu');
    const from = filters.elements.namedItem('from');
    const to = filters.elements.namedItem('to');
    const weekday = period.querySelector('input[type="checkbox"]');
    const dialog = recap.querySelector('#break-photo-dialog');
    const title = dialog.querySelector('#break-photo-title');
    const meta = dialog.querySelector('#break-photo-meta');

    function closePeriod() {
        from.value = from.defaultValue;
        to.value = to.defaultValue;
        weekday.checked = weekday.defaultChecked;
        to.setCustomValidity('');
        period.open = false;
    }

    function updateDates() {
        to.min = from.value;
        to.setCustomValidity(to.value && to.value < from.value ? 'Tanggal akhir harus sama atau setelah tanggal awal.' : '');
    }

    function showProof(figure, url, time, template) {
        const link = figure.querySelector('a');
        const image = figure.querySelector('img');
        const notice = figure.querySelector('p');
        figure.querySelector('[data-photo-time]').textContent = time ? time + ' WITA' : '—';
        if (url) {
            link.href = url;
            image.src = url;
        } else {
            link.removeAttribute('href');
            image.removeAttribute('src');
        }
        link.hidden = !url;
        notice.hidden = Boolean(url);
        notice.textContent = time ? 'Foto bukti tidak tersedia.' : 'Jam selesai belum tercatat.';
        const metadata = figure.querySelector('[data-photo-metadata]');
        metadata.replaceChildren();
        if (url && template) metadata.append(template.content.cloneNode(true));
    }

    filters.addEventListener('input', updateDates);
    filters.addEventListener('change', event => {
        if (event.target.tagName !== 'SELECT') return;
        if (event.target.name === 'team_id') filters.elements.namedItem('user_id').value = '';
        closePeriod();
        updateDates();
        filters.requestSubmit();
    });
    recap.addEventListener('keydown', event => {
        if (event.key === 'Escape' && period.open && !dialog.open) {
            closePeriod();
            updateDates();
            period.querySelector('summary').focus();
        }
    });
    recap.addEventListener('click', event => {
        const sessionButton = event.target.closest('[data-break-sessions]');
        if (sessionButton) {
            const row = document.getElementById(sessionButton.getAttribute('aria-controls'));
            const expanded = row.hidden;
            row.hidden = !expanded;
            sessionButton.closest('tr').classList.toggle('open', expanded);
            sessionButton.setAttribute('aria-expanded', String(expanded));
            const label = sessionButton.getAttribute('aria-label').replace(/^(Lihat|Tutup)/, expanded ? 'Tutup' : 'Lihat');
            sessionButton.setAttribute('aria-label', label);
            sessionButton.querySelector('span').textContent = expanded ? 'Tutup sesi' : 'Lihat sesi';
        }

        const photoButton = event.target.closest('[data-break-photo]');
        if (photoButton && dialog.showModal && !dialog.open && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            event.preventDefault();
            title.textContent = photoButton.dataset.name;
            meta.textContent = photoButton.dataset.meta;
            const cell = photoButton.closest('td');
            showProof(dialog.querySelector('[data-photo-side="start"]'), photoButton.dataset.startPhoto,
                photoButton.dataset.start, cell.querySelector('[data-break-metadata="start"]'));
            showProof(dialog.querySelector('[data-photo-side="end"]'), photoButton.dataset.endPhoto,
                photoButton.dataset.end, cell.querySelector('[data-break-metadata="end"]'));
            dialog.showModal();
        }

        if (event.target.closest('[data-close-photo]') && dialog.matches(':modal')) {
            event.preventDefault();
            dialog.close();
        }
        if (event.target.closest('[data-break-period-cancel]')) {
            closePeriod();
            updateDates();
            period.querySelector('summary').focus();
        } else if (period.open && !period.contains(event.target)) {
            closePeriod();
            updateDates();
        }
    });
    dialog.addEventListener('close', () => {
        if (dialog.dataset.returnUrl) window.history.replaceState(null, '', dialog.dataset.returnUrl);
        delete dialog.dataset.returnUrl;
        dialog.querySelectorAll('img').forEach(image => image.removeAttribute('src'));
    });
    if (dialog.open && dialog.showModal) {
        dialog.removeAttribute('open');
        dialog.showModal();
    }
    updateDates();
})();
