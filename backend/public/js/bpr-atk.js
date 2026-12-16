(() => {
    const form = document.querySelector('[data-atk-form]');
    if (form) {
        const rows = form.querySelector('[data-atk-rows]');
        const template = form.querySelector('[data-atk-line]');
        const add = form.querySelector('[data-atk-add]');
        function reindex() {
            const lines = [...rows.children];
            add.hidden = lines.length >= 30;
            lines.forEach((line, index) => {
                line.querySelectorAll('[name]').forEach(input => {
                    input.name = input.name.replace(/^items\[[^\]]+\]/, 'items[' + index + ']');
                });
                line.querySelector('[data-atk-remove]').hidden = lines.length === 1;
            });
        }
        add.addEventListener('click', () => {
            if (rows.children.length >= 30) return;
            rows.append(template.content.cloneNode(true));
            reindex();
            rows.lastElementChild.querySelector('select').focus();
        });
        rows.addEventListener('click', event => {
            const button = event.target.closest('[data-atk-remove]');
            if (!button || rows.children.length <= 1) return;
            button.closest('[data-atk-row]').remove();
            reindex();
            add.focus();
        });
        reindex();
    }
    document.addEventListener('submit', event => {
        const message = event.submitter?.dataset.atkConfirm;
        if (message && !window.confirm(message)) event.preventDefault();
    });
})();
