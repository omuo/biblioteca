/* Vista previa de importación al estilo Calibre: cada campo ofrece los valores de las demás fuentes
   para sustituirlo con un clic, y cada fuente puede aplicarse entera. */
(function () {
  'use strict';

  function norm(v) { return String(v == null ? '' : v).trim(); }

  document.querySelectorAll('.lookup').forEach(function (box) {
    var cands = [];
    try { cands = JSON.parse(box.getAttribute('data-candidates') || '[]'); } catch (e) { return; }
    var inputs = {};
    box.querySelectorAll('[data-field]').forEach(function (el) { inputs[el.getAttribute('data-field')] = el; });

    function render(field) {
      var holder = box.querySelector('[data-alts="' + field + '"]');
      var input = inputs[field];
      if (!holder || !input) { return; }
      holder.textContent = '';
      var seen = {};
      cands.forEach(function (c) {
        var v = norm(c[field]);
        if (!v || seen[v] || v === norm(input.value)) { return; }
        seen[v] = true;
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'chip alt';
        b.title = c.source + ': ' + v;
        b.textContent = c.source + ': ' + (v.length > 60 ? v.slice(0, 57) + '…' : v);
        b.addEventListener('click', function () { input.value = v; renderAll(); });
        holder.appendChild(b);
      });
    }
    function renderAll() { Object.keys(inputs).forEach(render); }

    Object.keys(inputs).forEach(function (f) { inputs[f].addEventListener('input', function () { render(f); }); });

    box.querySelectorAll('[data-use-source]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var c = cands[parseInt(btn.getAttribute('data-use-source'), 10)];
        if (!c) { return; }
        Object.keys(inputs).forEach(function (f) { if (norm(c[f]) !== '') { inputs[f].value = norm(c[f]); } });
        var first = (c.covers || [])[0];
        if (first) {
          box.querySelectorAll('input[type=radio]').forEach(function (r) { if (r.value === first) { r.checked = true; } });
        }
        renderAll();
      });
    });

    // Portadas que no cargan (o que son un píxel vacío) se descartan de la galería.
    box.querySelectorAll('.cover-opt img').forEach(function (img) {
      function drop() { var l = img.closest('.cover-opt'); if (l) { l.remove(); } }
      img.addEventListener('error', drop);
      img.addEventListener('load', function () {
        if (img.naturalWidth < 20) { drop(); return; }
        var cap = img.parentNode.querySelector('small');
        if (!cap) { cap = document.createElement('small'); img.parentNode.appendChild(cap); }
        cap.textContent = img.naturalWidth + '×' + img.naturalHeight;
      });
    });

    renderAll();
  });
})();
