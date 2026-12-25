/* CERCA landing: parallax por scroll/puntero, selector de persona, revelado, captcha y botón fijo. */
(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Parallax de capas ([data-speed]) con requestAnimationFrame
    const layers = [...document.querySelectorAll('[data-speed]')];
    let ticking = false, mx = 0, my = 0;
    const paint = () => {
        const y = window.scrollY;
        layers.forEach((el) => {
            const s = parseFloat(el.dataset.speed || '0');
            el.style.transform = 'translate3d(' + (mx * s * 40).toFixed(1) + 'px,' + (-y * s + my * s * 30).toFixed(1) + 'px,0)';
        });
        ticking = false;
    };
    const queue = () => { if (!ticking) { ticking = true; requestAnimationFrame(paint); } };
    if (!reduce && layers.length) {
        window.addEventListener('scroll', queue, { passive: true });
        window.addEventListener('pointermove', (ev) => { mx = ev.clientX / innerWidth - .5; my = ev.clientY / innerHeight - .5; queue(); }, { passive: true });
        paint();
    }

    // Revelado al entrar en pantalla
    const rev = [...document.querySelectorAll('.reveal')];
    if ('IntersectionObserver' in window && !reduce) {
        const io = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .12 });
        rev.forEach((r) => io.observe(r));
    } else { rev.forEach((r) => r.classList.add('in')); }

    // Selector "¿A quién quieres tener cerca?": personaliza el mensaje
    const msg = document.getElementById('pick-msg'), chips = [...document.querySelectorAll('[data-pick]')];
    const art = document.querySelector('[data-pick-art]');
    chips.forEach((c) => c.addEventListener('click', () => {
        chips.forEach((o) => o.setAttribute('aria-pressed', String(o === c)));
        if (!msg) { return; }
        msg.classList.add('swap');
        setTimeout(() => { msg.textContent = c.dataset.msg; msg.classList.remove('swap'); }, 180);
        if (art && c.dataset.kind) { art.querySelectorAll('[data-kind]').forEach((a) => { a.hidden = a.dataset.kind !== c.dataset.kind; }); }
        document.querySelectorAll('[data-bst]').forEach((b) => { b.hidden = b.dataset.bst !== c.dataset.kind; });   // beneficios de la persona elegida
        const reg = document.querySelector('[data-pick-link]');
        if (reg && c.dataset.kind) { reg.href = reg.dataset.base + (reg.dataset.base.includes('?') ? '&' : '?') + 'para=' + encodeURIComponent(c.dataset.kind); }
    }));

    // Botón fijo en móvil: aparece tras el hero y se oculta al llegar a paquetes/contacto
    const sticky = document.querySelector('.sticky-cta'), hero = document.querySelector('.hero-land'), hide = document.querySelectorAll('#planes, #contacto');
    if (sticky && hero && 'IntersectionObserver' in window) {
        let past = false, over = 0;
        const upd = () => sticky.classList.toggle('show', past && over === 0);
        new IntersectionObserver((es) => { past = !es[0].isIntersecting; upd(); }).observe(hero);
        const io2 = new IntersectionObserver((es) => es.forEach((e) => { over += e.isIntersecting ? 1 : -1; if (over < 0) { over = 0; } upd(); }));
        hide.forEach((h) => io2.observe(h));
    }
})();

/* Asistente por pasos del registro (sin JS se ven todos los pasos seguidos). */
(() => {
    const form = document.getElementById('wizard');
    if (!form) { return; }
    const steps = [...form.querySelectorAll('.wiz-step')], total = steps.length;
    const fill = document.getElementById('wiz-fill'), gotoBtns = [...form.querySelectorAll('[data-goto]')];
    let cur = 0, maxReached = 0;
    form.classList.add('on');

    // Botones Atrás / Siguiente por paso
    steps.forEach((st, i) => {
        const nav = document.createElement('div'); nav.className = 'wiz-nav';
        if (i > 0) { nav.insertAdjacentHTML('beforeend', '<button type="button" class="nm-btn" data-prev>← Atrás</button>'); }
        if (i < total - 1) { nav.insertAdjacentHTML('beforeend', '<button type="button" class="nm-btn primary" data-next>Siguiente →</button>'); }
        st.appendChild(nav);
    });

    const validate = (i) => {
        const st = steps[i];
        if (i === 0) {   // si hay paquetes para elegir, uno debe estar marcado
            const radios = [...st.querySelectorAll('input[name=plan_id]')];
            if (radios.length && !radios.some((r) => r.checked)) { radios[0].setCustomValidity('Elige un paquete para continuar.'); radios[0].reportValidity(); radios[0].addEventListener('change', () => radios[0].setCustomValidity(''), { once: true }); return false; }
        }
        for (const f of st.querySelectorAll('input, select, textarea')) {
            if (f.closest('template') || f.disabled || f.type === 'hidden') { continue; }
            if (!f.checkValidity()) { f.reportValidity(); return false; }
        }
        return true;
    };

    const show = (i, scroll = true) => {
        cur = Math.max(0, Math.min(total - 1, i)); maxReached = Math.max(maxReached, cur);
        steps.forEach((s, k) => { s.hidden = k !== cur; s.classList.toggle('active', k === cur); });
        gotoBtns.forEach((b, k) => { b.classList.toggle('on', k === cur); b.classList.toggle('done', k < cur); b.setAttribute('aria-current', k === cur ? 'step' : 'false'); b.disabled = k > maxReached; });
        fill.style.width = ((cur) / (total - 1) * 100) + '%';
        if (scroll) { form.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
    };

    form.addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-next],[data-prev],[data-goto]'); if (!b) { return; }
        if (b.matches('[data-prev]')) { show(cur - 1); }
        else if (b.matches('[data-next]')) { if (validate(cur)) { show(cur + 1); } }
        else { const t = parseInt(b.dataset.goto, 10) - 1; if (t <= cur || validate(cur)) { show(t); } }
    });
    // Enter en un campo avanza de paso en vez de enviar el formulario a medias
    form.addEventListener('keydown', (ev) => { if (ev.key === 'Enter' && cur < total - 1 && ev.target.matches('input:not([type=checkbox]):not([type=radio])')) { ev.preventDefault(); if (validate(cur)) { show(cur + 1); } } });
    form.addEventListener('submit', (ev) => {
        for (let i = 0; i < total; i++) { if (!validate.call(null, i) ) { ev.preventDefault(); show(i, false); validate(i); return; } }
    });
    const start = Math.max(1, Math.min(total, parseInt(form.dataset.start || '1', 10))) - 1;
    maxReached = start; show(start, start > 0);
})();

/* Menú móvil: se cierra al elegir una opción o al tocar fuera */
(function () {
  'use strict';
  var menu = document.querySelector('.m-menu');
  if (!menu) { return; }
  menu.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', function () { menu.removeAttribute('open'); }); });
  document.addEventListener('click', function (e) { if (menu.hasAttribute('open') && !menu.contains(e.target)) { menu.removeAttribute('open'); } });
})();
