// Muestra solo las condiciones y campos que aplican al tipo de ficha elegido (persona / mascota).
(() => {
    'use strict';
    const apply = (root) => {
        const sel = root.querySelector('[data-type-select]');
        if (!sel) { return; }
        const subject = sel.selectedOptions[0]?.dataset.subject || 'person';
        root.querySelectorAll('[data-applies]').forEach((el) => {
            const ok = el.dataset.applies === 'all' || el.dataset.applies === subject;
            el.hidden = !ok;
            if (!ok) { el.querySelectorAll('input[type=checkbox]').forEach((c) => { c.checked = false; }); }
        });
    };
    document.addEventListener('change', (ev) => {
        if (ev.target.matches('[data-type-select]')) { apply(ev.target.closest('[data-profile-form]')); }
    });
    window.cercaProfileForm = apply;
})();
