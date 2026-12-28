(() => {
    const list = document.querySelector('#axis-sections');
    const order = document.querySelector('#axis-order');
    const presets = document.querySelector('#axis-preset');

    const updateOrder = () => {
        order.value = Array.from(list.children, (row) => row.dataset.section).join(',');
    };

    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-move]');
        if (!button) return;
        const row = button.closest('li');
        const neighbor = button.dataset.move === '-1' ? row.previousElementSibling : row.nextElementSibling;
        if (!neighbor) return;
        if (button.dataset.move === '-1') neighbor.before(row);
        else neighbor.after(row);
        updateOrder();
        button.focus();
    });

    document.querySelector('#axis-load-preset').addEventListener('click', () => {
        const sections = JSON.parse(presets.dataset.presets)[presets.value];
        const rows = new Map(Array.from(list.children, (row) => [row.dataset.section, row]));
        for (const [key, row] of rows) {
            row.querySelector('input[type=checkbox]').checked = sections.includes(key);
        }
        for (const key of [...sections, ...Array.from(rows.keys()).filter((id) => !sections.includes(id))]) {
            list.append(rows.get(key));
        }
        updateOrder();
    });

    const preview = document.querySelector('#axis-preview');
    if (preview) {
        const page = document.querySelector('#axis-preview-page');
        page.addEventListener('change', () => { preview.src = page.value; });
        for (const button of document.querySelectorAll('[data-axis-width]')) {
            button.addEventListener('click', () => { preview.style.width = button.dataset.axisWidth; });
        }
    }
})();
