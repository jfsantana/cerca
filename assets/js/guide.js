(() => {
    'use strict';
    const dialog = document.getElementById('autism-guide-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') { return; }
    document.querySelectorAll('[data-autism-guide]').forEach((a) => a.addEventListener('click', (ev) => {
        ev.preventDefault();
        dialog.showModal();
    }));
    dialog.addEventListener('click', (ev) => { if (ev.target === dialog) { dialog.close(); } });
})();
