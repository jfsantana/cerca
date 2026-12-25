/* Aceptación de acuerdos: cada casilla abre una ventana con el texto y solo se marca al leerlo hasta el final. */
(function () {
  'use strict';
  var boxes = document.querySelectorAll('input[data-legal]');
  if (!boxes.length || typeof HTMLDialogElement === 'undefined') { return; }   // sin soporte: casillas normales

  boxes.forEach(function (cb) {
    var dlg = document.getElementById('legal-' + cb.name);
    if (!dlg || typeof dlg.showModal !== 'function') { return; }
    var body = dlg.querySelector('.legal-body');
    var ok = dlg.querySelector('[data-legal-accept]');
    var hint = dlg.querySelector('[data-legal-hint]');

    function atEnd() { return body.scrollTop + body.clientHeight >= body.scrollHeight - 12; }
    function update() {
      if (atEnd()) { ok.disabled = false; hint.textContent = 'Ya puedes aceptar.'; }
    }
    function open() {
      ok.disabled = true;
      hint.textContent = 'Desplázate hasta el final para activar el botón.';
      dlg.showModal();
      body.scrollTop = 0;
      update();   // si el texto cabe sin desplazarse, se habilita de inmediato
      body.focus();
    }

    body.addEventListener('scroll', update);
    // Marcar la casilla = abrir el texto. Desmarcarla sí se permite (y obliga a leer de nuevo para volver a marcarla).
    cb.addEventListener('click', function (e) { if (cb.checked) { e.preventDefault(); open(); } });
    document.querySelectorAll('[data-legal-open="' + cb.name + '"]').forEach(function (a) {
      a.addEventListener('click', function (e) { e.preventDefault(); open(); });
    });
    ok.addEventListener('click', function () { if (!ok.disabled) { cb.checked = true; dlg.close(); } });
    dlg.querySelector('[data-legal-close]').addEventListener('click', function () { dlg.close(); });
    // clic fuera del cuadro = cerrar (sin aceptar)
    dlg.addEventListener('click', function (e) { if (e.target === dlg) { dlg.close(); } });
  });
})();
