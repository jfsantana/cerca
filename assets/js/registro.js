/* Registro: bloques de fichas, cupo según paquete y precios de artículos. */
(() => {
    const box = document.getElementById('persons'), tpl = document.getElementById('person-tpl'), add = document.getElementById('add-person'), lim = document.getElementById('person-limit');
    const radios = [...document.querySelectorAll('input[name=plan_id]')];
    const plan = () => radios.find((r) => r.checked);
    const max = () => (plan() ? parseInt(plan().dataset.max || '1', 10) : 20);
    const refresh = () => {
        const blocks = [...box.querySelectorAll('[data-person]')];
        blocks.forEach((b, i) => { b.querySelector('[data-person-title]').textContent = 'Ficha ' + (i + 1); b.querySelector('[data-remove]').hidden = blocks.length === 1; });
        add.hidden = blocks.length >= max();
        const inc = plan() ? plan().dataset.inc : '';
        document.querySelectorAll('.art-price[data-type]').forEach((el) => {
            if (el.dataset.orig === undefined) { el.dataset.orig = el.textContent; }
            const isInc = inc && el.dataset.type === inc;
            el.textContent = isInc ? '✔ Incluido en tu paquete' : el.dataset.orig;
            el.style.fontWeight = isInc ? '700' : '400';
        });
        const p = plan();
        lim.textContent = !p ? 'Puedes registrar varias fichas; te indicaremos el paquete y el precio.' : (p.dataset.kind === 'family' ? 'Este paquete admite de ' + p.dataset.min + ' a ' + p.dataset.max + ' fichas (llevas ' + blocks.length + ').' : 'Cada ficha tendrá su propio paquete individual (llevas ' + blocks.length + ').') : '';
    };
    add.addEventListener('click', () => {
        const idx = Date.now() % 100000;
        const wrap = document.createElement('div');
        wrap.innerHTML = tpl.innerHTML.replaceAll('persons[9999]', 'persons[' + idx + ']').replace('Ficha 10000', 'Ficha');
        box.appendChild(wrap.firstElementChild);
        refresh();
    });
    box.addEventListener('click', (ev) => { if (ev.target.matches('[data-remove]')) { ev.target.closest('[data-person]').remove(); refresh(); } });
    radios.forEach((r) => r.addEventListener('change', refresh));
    refresh();
})();
