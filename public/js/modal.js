/* Ventana superpuesta: los enlaces con data-modal cargan su contenido (la misma URL con ?parcial=1) en un <dialog>.
   Sin JavaScript, el enlace sigue abriendo la página normal. */
(function () {
  'use strict';
  var dlg = document.getElementById('modal');
  if (!dlg || typeof dlg.showModal !== 'function') { return; }
  var body = document.getElementById('modal-body');

  function close() { dlg.close(); body.textContent = ''; }
  dlg.addEventListener('click', function (e) {
    if (e.target === dlg || (e.target.closest && e.target.closest('[data-modal-close]'))) { close(); }
  });

  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-modal]');
    if (!a || e.metaKey || e.ctrlKey || e.shiftKey || e.button !== 0) { return; }
    e.preventDefault();
    var url = new URL(a.href, location.href);
    url.searchParams.set('parcial', '1');
    body.textContent = '…';
    dlg.showModal();
    fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); })
      .then(function (html) { body.innerHTML = html; })
      .catch(function () { close(); location.href = a.href; });
  });
})();
