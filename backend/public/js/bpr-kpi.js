(() => {
    'use strict';

    document.querySelectorAll('[data-kpi-period]').forEach(form => {
        const views = [...form.querySelectorAll('[data-kpi-period-view]')];
        if (!views.length) return;
        const month = form.querySelector('[data-kpi-period-month]');
        const year = form.querySelector('[data-kpi-period-year]');
        const monthInput = month.querySelector('input');
        const yearInput = year.querySelector('input');
        function update(initial = false) {
            const yearly = views.find(view => view.checked)?.value === 'year';
            if (!initial && yearly && monthInput.value) yearInput.value = monthInput.value.slice(0, 4);
            if (!initial && !yearly && yearInput.value) monthInput.value = yearInput.value + monthInput.value.slice(4);
            month.hidden = yearly;
            monthInput.disabled = yearly;
            year.hidden = !yearly;
            yearInput.disabled = !yearly;
        }
        views.forEach(view => view.addEventListener('change', () => update()));
        update(true);
    });

    document.querySelectorAll('[data-kpi-target-plan]').forEach(form => {
        const allocation = form.querySelector('[data-kpi-allocate]');
        if (!allocation) return;
        const months = form.querySelector('[data-kpi-month-inputs]');
        function update() {
            const custom = allocation.value === 'custom';
            months.hidden = !custom;
            months.querySelectorAll('input').forEach(input => {
                input.required = custom;
                input.disabled = !custom;
            });
        }
        allocation.addEventListener('change', update);
        update();
    });

    function selectedText(select) {
        return select.value ? select.selectedOptions[0]?.textContent.trim() : '';
    }

    function option(value, text) {
        const item = document.createElement('option');
        item.value = value;
        item.textContent = text;
        return item;
    }

    document.querySelectorAll('[data-kpi-editor]').forEach(editor => {
        const forms = new Map(JSON.parse(editor.querySelector('[data-kpi-forms]').textContent).map(item => [item.id, item]));
        const source = editor.querySelector('[data-kpi-source]');
        const form = editor.querySelector('[data-kpi-form]');
        const calculation = editor.querySelector('[data-kpi-calculation]');
        const number = editor.querySelector('[data-kpi-number]');
        const numberLabel = editor.querySelector('[data-kpi-number-label]');
        const condition = editor.querySelector('[data-kpi-condition]');
        const units = editor.querySelector('input[name="unit"]');
        const preview = editor.querySelector('[data-kpi-preview]');

        function columns(initial = false) {
            const field = initial ? number.dataset.initial : number.value;
            const filter = initial ? condition.dataset.initial : condition.value;
            const selected = forms.get(form.value);
            number.replaceChildren(option('', 'Pilih kolom angka'));
            condition.replaceChildren(option('', 'Semua laporan'));
            for (const item of selected?.fields ?? []) {
                if (item.type === 'number') {
                    number.append(option(item.key, item.label));
                }
                if (item.type === 'choice') {
                    for (const value of item.options) {
                        condition.append(option(item.key + ':' + value, item.label + ' · ' + value));
                    }
                }
            }
            number.value = [...number.options].some(item => item.value === field) ? field : '';
            condition.value = [...condition.options].some(item => item.value === filter) ? filter : '';
        }

        function update() {
            editor.querySelectorAll('[data-source-fields]').forEach(block => {
                block.hidden = block.dataset.sourceFields !== source.value;
                block.querySelectorAll('input, select').forEach(input => { input.disabled = block.hidden; });
            });
            const report = source.value === 'report';
            const sum = report && calculation.value === 'sum';
            form.required = units.required = report;
            number.required = sum;
            number.disabled = numberLabel.hidden = !sum;

            let message;
            if (report) {
                const label = selectedText(form);
                const amount = selectedText(number);
                const filter = selectedText(condition);
                message = label
                    ? (sum ? (amount ? 'Jumlahkan ' + amount : 'Pilih kolom angka untuk dijumlahkan') : 'Setiap laporan yang memenuhi syarat dihitung satu')
                        + ' dari ' + label + (filter ? ' dengan syarat ' + filter : '') + '.'
                    : 'Pilih formulir. Realisasi berasal dari laporan yang sudah tercatat.';
            } else if (source.value === 'funding') {
                message = 'Dana baru ' + selectedText(editor.querySelector('select[name="product"]')) + ' dihitung dari laporan Funding tim.';
            } else if (source.value === 'official') {
                message = selectedText(editor.querySelector('select[name="official"]')) + ' dihitung setelah rekap diimpor.';
            } else {
                const parts = [...editor.querySelectorAll('input[name="components[]"]:checked')]
                    .map(input => input.parentElement.textContent.trim());
                message = parts.length >= 2 ? 'Jumlahkan ' + parts.join(' + ') + '.' : 'Pilih paling sedikit dua indikator dengan satuan yang sama.';
            }
            preview.textContent = message;
        }

        form.addEventListener('change', () => columns());
        editor.addEventListener('change', update);
        columns(true);
        update();
    });

    document.querySelectorAll('[data-kpi-trend]').forEach(container => {
        const points = JSON.parse(container.querySelector('[data-kpi-points]').textContent);
        const canvas = container.querySelector('canvas');
        const context = canvas.getContext('2d');
        if (!context || !points.length) return;
        const target = container.dataset.target ? Number(container.dataset.target) : null;
        const currency = container.dataset.unit === 'Rp';
        const formatter = new Intl.NumberFormat('id-ID', {notation: 'compact', maximumFractionDigits: 1});
        const values = points.map(point => Number(point.value));
        const dates = points.map(point => Date.parse(point.date + 'T00:00:00Z'));
        const max = Math.max(1, target ?? 0, ...values);
        const min = Math.min(0, ...values);
        const ticks = Array.from({length: 5}, (_, index) => min + (max - min) * index / 4);

        function draw() {
            const width = Math.floor(canvas.clientWidth);
            const height = Math.floor(canvas.clientHeight);
            if (width < 110 || height < 80) return;
            const pixelRatio = Math.min(2, window.devicePixelRatio || 1);
            canvas.width = width * pixelRatio;
            canvas.height = height * pixelRatio;
            context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
            context.font = '11px system-ui, sans-serif';
            const labels = ticks.map(value => (currency ? 'Rp' : '') + formatter.format(value));
            const left = Math.ceil(Math.max(...labels.map(label => context.measureText(label).width))) + 9;
            const right = width - 10;
            const top = 11;
            const bottom = height - 25;
            const span = dates.at(-1) - dates[0];
            const x = index => span ? left + (right - left) * (dates[index] - dates[0]) / span : (left + right) / 2;
            const y = value => bottom - (bottom - top) * (value - min) / (max - min);
            const horizontal = (level, color) => {
                context.beginPath();
                context.moveTo(left, y(level));
                context.lineTo(right, y(level));
                context.strokeStyle = color;
                context.stroke();
            };

            context.lineWidth = 1;
            context.fillStyle = '#425d79';
            context.textAlign = 'right';
            context.textBaseline = 'middle';
            ticks.forEach((tick, index) => {
                horizontal(tick, '#dce6ef');
                context.fillText(labels[index], left - 4, y(tick));
            });
            if (target !== null) {
                context.setLineDash([5, 4]);
                horizontal(target, '#637d99');
                context.setLineDash([]);
            }
            context.beginPath();
            values.forEach((value, index) => {
                if (index === 0) context.moveTo(x(index), y(value));
                else context.lineTo(x(index), y(value));
            });
            context.lineWidth = 2.3;
            context.strokeStyle = '#206492';
            context.stroke();
            context.fillStyle = '#206492';
            context.beginPath();
            context.arc(x(values.length - 1), y(values.at(-1)), 4, 0, Math.PI * 2);
            context.fill();

            const last = points.length - 1;
            for (const index of new Set([0, Math.floor(last / 2), last])) {
                if (last > 0 && index !== 0 && index !== last && width < 310) continue;
                context.fillStyle = '#425d79';
                context.textAlign = last === 0 ? 'center' : (index === 0 ? 'left' : (index === last ? 'right' : 'center'));
                context.fillText(points[index].date.slice(8, 10) + '/' + points[index].date.slice(5, 7), x(index), bottom + 15);
            }
        }

        draw();
        if ('ResizeObserver' in window) {
            new ResizeObserver(draw).observe(container);
        } else {
            window.addEventListener('resize', draw, {passive: true});
        }
    });
})();
