/* Búsqueda en el Tesauro de la UNESCO: al elegir un término se crea en la biblioteca (con sus genéricos)
   y su nombre se añade al campo de materias. */
(function () {
  'use strict';
  document.querySelectorAll('.unesco').forEach(function (box) {
    var input = box.querySelector('[data-unesco-input]');
    var out = box.querySelector('[data-unesco-results]');
    var tid = box.getAttribute('data-target');
    var target = tid ? document.getElementById(tid) : (box.closest('.card') || document).querySelector('[data-field="subjects"]');
    if (!target) { return; }
    var timer = null, seq = 0;

    function msg(text) { out.textContent = ''; var p = document.createElement('span'); p.className = 'muted'; p.textContent = text; out.appendChild(p); }

    function add(r, btn) {
      btn.disabled = true;
      var body = new URLSearchParams({ uri: r.uri, _token: box.getAttribute('data-token') });
      fetch(box.getAttribute('data-add'), { method: 'POST', headers: { Accept: 'application/json' }, body: body })
        .then(function (x) { if (!x.ok) { throw new Error(); } return x.json(); })
        .then(function (d) {
          var cur = target.value.split(';').map(function (t) { return t.trim(); }).filter(Boolean);
          if (cur.map(function (t) { return t.toLowerCase(); }).indexOf(d.name.toLowerCase()) < 0) { cur.push(d.name); }
          target.value = cur.join('; ');
          target.dispatchEvent(new Event('input', { bubbles: true }));
          btn.classList.add('secondary');
          btn.title = d.path;
        })
        .catch(function () { btn.disabled = false; msg(box.getAttribute('data-error')); });
    }

    function run() {
      var q = input.value.trim(), mine = ++seq;
      if (q.length < 2) { out.textContent = ''; return; }
      fetch(box.getAttribute('data-search') + '?q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } })
        .then(function (x) { if (!x.ok) { throw new Error(); } return x.json(); })
        .then(function (d) {
          if (mine !== seq) { return; }
          out.textContent = '';
          if (!d.results.length) { msg('—'); return; }
          d.results.forEach(function (r) {
            var b = document.createElement('button');
            b.type = 'button'; b.className = 'chip'; b.textContent = r.label; b.title = r.code;
            b.addEventListener('click', function () { add(r, b); });
            out.appendChild(b);
          });
        })
        .catch(function () { if (mine === seq) { msg(box.getAttribute('data-error')); } });
    }

    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(run, 350); });
    input.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); clearTimeout(timer); run(); } });
  });
})();
