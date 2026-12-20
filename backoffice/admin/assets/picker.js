/* Selettore immagini riutilizzabile: WK.pickImage(cb) */
(function () {
  var modal = document.getElementById('m-picker');
  if (!modal) return;
  var grid = document.getElementById('picker-grid'), q = document.getElementById('picker-q'), up = document.getElementById('picker-up');
  var cache = null, cb = null;
  function render() {
    var term = q.value.trim().toLowerCase();
    grid.innerHTML = '';
    (cache || []).filter(function (f) { return !term || f.name.toLowerCase().indexOf(term) >= 0; }).forEach(function (f) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'pick';
      b.innerHTML = '<img loading="lazy" alt="" src="../' + WK.esc(f.path) + '"><span>' + WK.esc(f.name) + '</span>';
      b.addEventListener('click', function () { WK.close(modal); if (cb) cb(f); });
      grid.appendChild(b);
    });
    if (!grid.children.length) grid.innerHTML = '<p class="muted">Nessuna immagine trovata.</p>';
  }
  function load() { return WK.api('media.list').then(function (j) { cache = j.images; render(); }).catch(WK.fail); }
  WK.pickImage = function (fn) { cb = fn; WK.open(modal); q.value = ''; load(); };
  q.addEventListener('input', render);
  up.addEventListener('change', function () {
    var f = up.files[0]; if (!f) return;
    WK.toast('Caricamento in corso…');
    WK.upload('media.upload', f).then(function (j) { up.value = ''; WK.close(modal); if (cb) cb(j.file); }).catch(WK.fail);
  });
})();
