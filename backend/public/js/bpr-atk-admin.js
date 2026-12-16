(() => {
    const layout = document.querySelector('.atk-admin-layout');
    if (!layout) return;

    for (const select of layout.querySelectorAll('[data-atk-filter]')) {
        select.addEventListener('change', () => select.form.requestSubmit());
    }

    const drawer = layout.querySelector('[data-atk-drawer]');
    if (!drawer) return;

    if (typeof drawer.showModal === 'function') {
        drawer.open = false;
        drawer.showModal();
        drawer.querySelector('h2').focus();
        drawer.addEventListener('cancel', event => {
            event.preventDefault();
            window.location.assign(drawer.querySelector('[data-atk-close]').href);
        });
    }

    const summary = drawer.querySelector('[data-atk-balance]');
    const quantity = drawer.querySelector('[data-atk-quantity]');
    if (!summary || !quantity) return;

    const balance = Number(summary.dataset.atkBalance);
    const unit = summary.dataset.atkUnit;
    const number = new Intl.NumberFormat('id-ID');
    const refreshBalance = () => {
        const added = quantity.validity.valid ? quantity.valueAsNumber : 0;
        summary.querySelector('[data-atk-added]').textContent = `+${number.format(added)} ${unit}`;
        summary.querySelector('[data-atk-result]').textContent = `${number.format(balance + added)} ${unit}`;
    };
    quantity.addEventListener('input', refreshBalance);
    refreshBalance();
})();
