(function () {
  var grid = document.getElementById('m-grid'), q = document.getElementById('m-q'), unused = document.getElementById('m-unused');
  var dz = document.getElementById('dz'), inp = document.getElementById('m-file'), prog = document.getElementById('dz-progress'), all = [];
  function render() {
    var t = q.value.trim().toLowerCase();
    var rows = all.filter(function (f) { return (!t || f.name.toLowerCase().indexOf(t) >= 0) && (!unused.checked || !f.used); });
    document.getElementById('m-count').textContent = rows.length + ' di ' + all.length;
    grid.innerHTML = '';
    rows.forEach(function (f) {
      var d = document.createElement('div'); d.className = 'media-card';
      d.innerHTML = '<img loading="lazy" alt="" src="../' + WK.esc(f.path) + '"><div class="mc"><span class="nm">' + WK.esc(f.name) + '</span>' +
        '<span class="muted">' + (f.w ? f.w + '×' + f.h + ' · ' : '') + WK.fmtSize(f.size) + '</span>' +
        '<span>' + (f.used ? '<span class="badge badge-ok">Usata in ' + f.used + (f.used === 1 ? ' pagina' : ' pagine') + '</span>' : '<span class="badge">Non usata</span>') + '</span></div>' +
        '<div class="mb"><button type="button" class="btn btn-sm" data-copy="' + WK.esc(f.path) + '">Copia indirizzo</button>' +
        (f.used || f.protected ? '' : '<button type="button" class="btn btn-sm btn-danger" data-del="' + WK.esc(f.name) + '">Elimina</button>') + '</div>';
      grid.appendChild(d);
    });
  }
  function load() { WK.api('media.list').then(function (j) { all = j.images; render(); }).catch(WK.fail); }
  grid.addEventListener('click', function (e) {
    var c = e.target.closest('[data-copy]'), d = e.target.closest('[data-del]');
    if (c) { var v = c.getAttribute('data-copy'); (navigator.clipboard ? navigator.clipboard.writeText(v) : Promise.reject()).then(function () { WK.toast('Indirizzo copiato: ' + v, 'ok'); }, function () { prompt('Copia questo indirizzo:', v); }); }
    if (d && confirm('Eliminare definitivamente questa foto?')) WK.api('media.delete', { name: d.getAttribute('data-del'), kind: 'img' }).then(function () { WK.toast('Foto eliminata.', 'ok'); load(); }).catch(WK.fail);
  });
  function send(files) {
    files = Array.prototype.slice.call(files); if (!files.length) return;
    prog.hidden = false; var n = 0;
    (function next() {
      if (!files.length) { prog.hidden = true; load(); return; }
      var f = files.shift(); n++; prog.textContent = 'Caricamento ' + n + ': ' + f.name + '…';
      WK.upload('media.upload', f).then(next, function (e) { WK.fail(e); next(); });
    })();
  }
  inp.addEventListener('change', function () { send(inp.files); inp.value = ''; });
  ['dragenter', 'dragover'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.add('over'); }); });
  ['dragleave', 'drop'].forEach(function (ev) { dz.addEventListener(ev, function (e) { e.preventDefault(); dz.classList.remove('over'); }); });
  dz.addEventListener('drop', function (e) { send(e.dataTransfer.files); });
  q.addEventListener('input', render); unused.addEventListener('change', render);
  load();
})();
