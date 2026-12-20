(function () {
  var body = document.querySelector('#n-table tbody'), m = document.getElementById('m-news'), editing = null;
  var $ = function (i) { return document.getElementById(i); };
  var bodyIt = $('f-body-it'), bodyEn = $('f-body-en');
  function load() {
    WK.api('news.list').then(function (j) {
      $('n-count').textContent = j.news.length + ' notizie';
      body.innerHTML = '';
      j.news.forEach(function (n) {
        var tr = document.createElement('tr');
        tr.innerHTML = '<td>' + (n.image ? '<img class="mini" alt="" src="../' + WK.esc(n.image) + '">' : '') + '</td><td><strong>' + WK.esc(n.title_it) + '</strong><span class="muted">' + WK.esc(n.title_en) + '</span></td><td class="nowrap">' + WK.esc(n.date || '') +
          '</td><td>' + (n.needs_review ? '<span class="badge badge-warn">Da controllare</span>' : '<span class="badge badge-ok">Allineata</span>') +
          '</td><td class="r nowrap"><button class="btn btn-sm" type="button" data-meta="' + WK.esc(n.path) + '">Titoli e foto</button> <a class="btn btn-sm" href="index.php?p=edit&f=' + encodeURIComponent(n.path) + '">Testo IT</a> ' +
          (n.pair ? '<a class="btn btn-sm" href="index.php?p=edit&f=' + encodeURIComponent(n.pair) + '">Testo EN</a> ' : '') + '<button class="btn btn-sm btn-danger" type="button" data-del="' + WK.esc(n.path) + '">Elimina</button></td>';
        body.appendChild(tr);
      });
    }).catch(WK.fail);
  }
  function setImg(p) { $('f-img').value = p || ''; var im = $('f-img-prev'); im.hidden = !p; if (p) im.src = '../' + p; }
  function reset() { ['f-date', 'f-title-it', 'f-title-en', 'f-desc-it', 'f-desc-en'].forEach(function (i) { $(i).value = ''; }); bodyIt.innerHTML = ''; bodyEn.innerHTML = ''; setImg(''); }
  function openNew() {
    editing = null; reset(); $('f-date').value = new Date().toISOString().slice(0, 10);
    $('m-news-t').textContent = 'Nuova notizia'; $('f-submit').textContent = 'Crea notizia';
    $('rt-it-wrap').hidden = false; $('rt-en-wrap').hidden = false; WK.open(m);
  }
  function openEdit(path) {
    WK.api('news.get', { path: path }).then(function (j) {
      var n = j.news; editing = n.path; reset();
      $('f-date').value = n.date || ''; $('f-title-it').value = n.title_it; $('f-title-en').value = n.title_en;
      $('f-desc-it').value = n.desc_it; $('f-desc-en').value = n.desc_en; setImg(n.image);
      $('rt-it-wrap').hidden = true; $('rt-en-wrap').hidden = true;
      $('m-news-t').textContent = 'Titoli, data e foto'; $('f-submit').textContent = 'Salva'; WK.open(m);
    }).catch(WK.fail);
  }
  $('n-new').addEventListener('click', openNew);
  if (/[?&]new=1/.test(location.search)) openNew();
  body.addEventListener('click', function (e) {
    var a = e.target.closest('[data-meta]'), d = e.target.closest('[data-del]');
    if (a) openEdit(a.getAttribute('data-meta'));
    if (d && confirm('Eliminare questa notizia in italiano e inglese? Verrà tolta anche dall’elenco e dalla sitemap.')) WK.api('news.delete', { path: d.getAttribute('data-del') }).then(function () { WK.toast('Notizia eliminata.', 'ok'); load(); }).catch(WK.fail);
  });
  $('f-img-pick').addEventListener('click', function () { WK.pickImage(function (f) { setImg(f.path); }); });
  // mini editor di testo
  m.addEventListener('mousedown', function (e) { if (e.target.closest('[data-rt]')) e.preventDefault(); });
  m.addEventListener('click', function (e) {
    var b = e.target.closest('[data-rt]'); if (!b) return;
    var c = b.getAttribute('data-rt');
    if (c === 'link') { var u = prompt('Indirizzo del link (https://…):'); if (u && /^(https?:|mailto:|tel:|[a-z0-9._/-]+\.html)/i.test(u)) document.execCommand('createLink', false, u); }
    else document.execCommand(c, false, null);
  });
  [bodyIt, bodyEn].forEach(function (el) {
    el.addEventListener('paste', function (e) { e.preventDefault(); document.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain')); });
  });
  function toHtml(el) {
    var c = el.cloneNode(true);
    c.querySelectorAll('*').forEach(function (n) {
      if (!/^(P|B|STRONG|I|EM|UL|OL|LI|A|BR)$/.test(n.tagName)) { n.replaceWith.apply(n, Array.prototype.slice.call(n.childNodes)); return; }
      Array.prototype.slice.call(n.attributes).forEach(function (a) { if (!(n.tagName === 'A' && a.name === 'href')) n.removeAttribute(a.name); });
    });
    var html = c.innerHTML.trim();
    if (!/<p[\s>]/.test(html)) html = html.split(/<br\s*\/?>\s*<br\s*\/?>|\n\n/).map(function (s) { return '<p>' + s.replace(/<br\s*\/?>/g, ' ') + '</p>'; }).join('');
    return html;
  }
  $('f-news').addEventListener('submit', function (e) {
    e.preventDefault();
    var data = { date: $('f-date').value, image: $('f-img').value, title_it: $('f-title-it').value, title_en: $('f-title-en').value, desc_it: $('f-desc-it').value, desc_en: $('f-desc-en').value };
    if (!data.image) return WK.toast('Scegli un’immagine di copertina.', 'err');
    var p;
    if (editing) { data.path = editing; p = WK.api('news.update', data); }
    else { data.body_it = toHtml(bodyIt); data.body_en = toHtml(bodyEn); p = WK.api('news.create', data); }
    p.then(function () { WK.close(m); WK.toast(editing ? 'Notizia aggiornata.' : 'Notizia creata in italiano e inglese.', 'ok'); load(); }).catch(WK.fail);
  });
  load();
})();
