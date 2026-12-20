(function () {
  var body = document.querySelector('#d-table tbody'), inp = document.getElementById('d-file');
  function load() {
    WK.api('media.list').then(function (j) {
      body.innerHTML = '';
      if (!j.docs.length) body.innerHTML = '<tr><td colspan="6" class="muted">Nessun documento caricato.</td></tr>';
      j.docs.forEach(function (d) {
        var tr = document.createElement('tr');
        tr.innerHTML = '<td><a href="../' + WK.esc(d.path) + '" target="_blank" rel="noopener">' + WK.esc(d.name) + '</a></td><td><code>' + WK.esc(d.path) + '</code></td><td>' + WK.fmtSize(d.size) +
          '</td><td>' + new Date(d.mtime * 1000).toLocaleDateString('it-IT') + '</td><td>' + (d.used ? d.used + ' pagine' : '—') + '</td><td class="r">' +
          (d.used ? '' : '<button class="btn btn-sm btn-danger" type="button" data-del="' + WK.esc(d.name) + '">Elimina</button>') + '</td>';
        body.appendChild(tr);
      });
    }).catch(WK.fail);
  }
  body.addEventListener('click', function (e) {
    var b = e.target.closest('[data-del]');
    if (b && confirm('Eliminare questo documento?')) WK.api('media.delete', { name: b.getAttribute('data-del'), kind: 'doc' }).then(function () { WK.toast('Documento eliminato.', 'ok'); load(); }).catch(WK.fail);
  });
  inp.addEventListener('change', function () {
    if (!inp.files[0]) return;
    WK.upload('doc.upload', inp.files[0]).then(function (j) { WK.toast('Caricato: ' + j.file.path, 'ok'); inp.value = ''; load(); }).catch(WK.fail);
  });
  load();
})();
