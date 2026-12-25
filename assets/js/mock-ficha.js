/* Landing: cada tarjeta de persona muestra su propia ficha de ejemplo (datos ficticios). */
(function () {
  'use strict';
  var panels = document.querySelectorAll('[data-mock-panel]');
  var cards = document.querySelectorAll('.people-card[data-mock]');
  var mock = document.getElementById('ficha-ejemplo');
  if (!panels.length || !cards.length || !mock) { return; }
  var calm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function show(i) {
    panels.forEach(function (p) { p.hidden = p.getAttribute('data-mock-panel') !== String(i); });
    cards.forEach(function (c) { c.classList.toggle('is-active', c.getAttribute('data-mock') === String(i)); });
    // En pantallas donde el boceto queda fuera de vista (celular), se lleva al usuario hasta él.
    var r = mock.getBoundingClientRect();
    if (r.top < 60 || r.bottom > window.innerHeight) { mock.scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'center' }); }
  }
  cards.forEach(function (c) { c.addEventListener('click', function () { show(c.getAttribute('data-mock')); }); });
})();
