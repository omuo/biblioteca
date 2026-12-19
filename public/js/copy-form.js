// Formulario de ejemplar: muestra los campos de ejemplar digital o físico según el medio elegido.
(function () {
    function sync(root) {
        var digital = root.querySelector('[data-medium]').value === 'digital';
        root.querySelector('[data-digital]').hidden = !digital;
        root.querySelector('[data-physical]').hidden = digital;
        var source = root.querySelector('[data-source]').value;
        root.querySelectorAll('[data-for]').forEach(function (el) {
            el.hidden = el.getAttribute('data-for').split(' ').indexOf(source) === -1;
        });
    }
    document.addEventListener('change', function (e) {
        var root = e.target.closest && e.target.closest('[data-copy-form]');
        if (root) { sync(root); }
    });
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-copy-form]').forEach(sync);
    });
})();
