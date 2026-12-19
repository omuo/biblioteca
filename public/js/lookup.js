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


    // Signatura: se recalcula (CDU + 3 letras del autor + 3 del título) mientras no se edite a mano.
    var sig = inputs.signature;
    if (sig) {
      var manual = false;
      var ARTICLES = ['el', 'la', 'los', 'las', 'lo', 'un', 'una', 'unos', 'unas', 'the', 'a', 'an', 'l', 'le', 'les', 'il', 'der', 'die', 'das'];
      var PARTICLES = ['de', 'del', 'la', 'las', 'los', 'van', 'von', 'der', 'da', 'di', 'y'];
      var letters = function (t) { return t.replace(/[^\p{L}]/gu, '').slice(0, 3); };
      var surname = function (n) {
        n = n.trim();
        if (n.indexOf(',') >= 0) { return n.split(',')[0]; }
        var w = n.split(/\s+/), last = w.pop() || '';
        while (w.length && PARTICLES.indexOf(last.toLowerCase()) >= 0) { last = w.pop(); }
        return last;
      };
      var noArticle = function (t) {
        t = t.replace(/^[^\p{L}\p{N}]+/u, '');
        var m = t.match(/^(\p{L}+)(?:['’]|\s+)(.+)$/su);
        return m && ARTICLES.indexOf(m[1].toLowerCase()) >= 0 ? m[2] : t;
      };
      var val = function (f) { return inputs[f] ? norm(inputs[f].value) : ''; };
      var compute = function () {
        // «Apellido, Nombre» (una sola coma) es un autor; con más comas se toma el primer autor.
        var sorted = inputs.authors && inputs.authors.getAttribute('data-sort');
        var author = sorted && val('authors') === inputs.authors.defaultValue ? sorted : (val('authors').match(/,/g) || []).length === 1 ? val('authors') : val('authors').split(',')[0];
        return [val('udc') || val('dewey'), letters(surname(author)).toUpperCase(), letters(noArticle(val('title'))).toLowerCase()].filter(Boolean).join(' ');
      };
      sig.addEventListener('input', function (e) { if (e.isTrusted) { manual = true; } });
      ['title', 'authors', 'udc', 'dewey'].forEach(function (f) {
        if (inputs[f]) { inputs[f].addEventListener('input', function () { if (!manual) { sig.value = compute(); } }); }
      });
    }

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
