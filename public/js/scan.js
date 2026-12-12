// Escáner de ISBN con la cámara (API BarcodeDetector). Sin dependencias; si el navegador no la admite, el botón no aparece.
(function () {
  var start = document.getElementById('scan-start');
  if (!start) return;
  if (!('BarcodeDetector' in window) || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) return;
  start.hidden = false;
  var box = document.getElementById('scanner'), video = document.getElementById('scan-video'),
      status = document.getElementById('scan-status'), area = document.getElementById('isbns'),
      stop = document.getElementById('scan-stop'), stream = null, timer = null, last = '';
  var detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a'] });

  function halt() {
    clearInterval(timer);
    if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
    stream = null; box.hidden = true; video.srcObject = null;
  }
  function tick() {
    if (!video.videoWidth) return;
    detector.detect(video).then(function (codes) {
      codes.forEach(function (c) {
        var v = c.rawValue;
        // Los libros llevan EAN-13 que empieza por 978/979 (ISBN-13).
        if (/^97[89]\d{10}$/.test(v) && v !== last) {
          last = v;
          area.value = (area.value.trim() ? area.value.trim() + '\n' : '') + v;
          status.textContent = start.dataset.added + ' ' + v;
          if (navigator.vibrate) navigator.vibrate(80);
        }
      });
    }).catch(function () {});
  }
  start.addEventListener('click', function () {
    navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }).then(function (s) {
      stream = s; video.srcObject = s; video.play(); box.hidden = false;
      status.textContent = start.dataset.scanning; last = '';
      timer = setInterval(tick, 350);
    }).catch(function () { alert(start.dataset.denied); });
  });
  stop.addEventListener('click', halt);
  document.getElementById('isbn-form').addEventListener('submit', halt);
})();
