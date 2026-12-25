/* Comportamientos que antes eran atributos en línea (onclick/onsubmit), para poder usar una CSP estricta. */
document.addEventListener('click', (ev) => {
    const c = ev.target.closest('[data-confirm]');
    if (c && c.tagName !== 'FORM' && !window.confirm(c.dataset.confirm)) { ev.preventDefault(); return; }
    const o = ev.target.closest('[data-open]');
    if (o) { const d = document.getElementById(o.dataset.open); if (d) { d.open = true; } }
});
document.addEventListener('submit', (ev) => {
    const f = ev.target;
    if (f.matches && f.matches('form[data-confirm]') && !window.confirm(f.dataset.confirm)) { ev.preventDefault(); }
});

// Captcha: cambiar la imagen
document.addEventListener('click', (ev) => {
    const b = ev.target.closest('[data-captcha-refresh]'); if (!b) { return; }
    const img = b.parentElement.querySelector('img'); img.src = img.dataset.captchaSrc + '&r=' + Date.now();
    const inp = b.parentElement.querySelector('input'); if (inp) { inp.value = ''; inp.focus(); }
});
