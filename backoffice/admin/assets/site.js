(function () {
  'use strict';
  var $ = function (i) { return document.getElementById(i); };
  /* =================== PIÈ DI PAGINA =================== */
  var lang = 'it', mode = 'vis', frame = $('ft-frame'), doc = null, root = null, sel = null, dirty = false, info = null, ta = $('ft-html');
  var frameCss = new URL('assets/frame.css', location.href).href;
  var LEAF = /^(H[1-6]|P|LI|SPAN|DIV|A|SMALL|STRONG|B|LABEL)$/;
  var BLOCKS = 'p,h1,h2,h3,h4,h5,h6,li,ul,ol,div,section,article,table,figure,img,svg,form,iframe,button,input';
  function setDirty(v) { dirty = v; $('ft-dirty').hidden = !v; }
  function abs(base, h) { return /^https?:/.test(h) ? h : new URL(h, base).href; }
  function build(html) {
    var base = new URL('../' + info.dir, location.href).href;
    frame.srcdoc = '<!doctype html><html lang="' + lang + '"><head><meta charset="utf-8"><base href="' + base + '">' +
      info.styles.map(function (s) { return '<link rel="stylesheet" href="' + abs(base, s) + '">'; }).join('') +
      '<link rel="stylesheet" href="' + frameCss + '"></head><body class="ed-footer">' + html + '</body></html>';
  }
  frame.addEventListener('load', function () {
    doc = frame.contentDocument; root = doc.querySelector('footer'); sel = null; showSel();
    if (!root) return;
    root.querySelectorAll('*').forEach(function (el) {
      if (!LEAF.test(el.tagName) || el.closest('svg') || el.closest('.ed-text') || el.querySelector(BLOCKS)) return;
      var has = Array.prototype.some.call(el.childNodes, function (n) { return n.nodeType === 3 && n.nodeValue.trim(); });
      if (!has && !/^(P|LI|H[1-6])$/.test(el.tagName)) return;
      el.classList.add('ed-text'); el.setAttribute('contenteditable', 'true');
    });
    doc.addEventListener('click', function (e) {
      var t = e.target; if (!t.closest) return;
      if (t.closest('a')) e.preventDefault();
      var el = t.closest('a') || t.closest('.ed-text') || t;
      select(el === root || el === doc.body ? null : el);
    });
    doc.addEventListener('input', function () { setDirty(true); });
    doc.addEventListener('keydown', function (e) { if (e.key === 'Enter' && e.target.classList && e.target.classList.contains('ed-text') && e.target.tagName !== 'LI') { e.preventDefault(); doc.execCommand('insertLineBreak'); } });
    doc.addEventListener('paste', function (e) { e.preventDefault(); doc.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain').replace(/\s*\n+\s*/g, ' ')); });
    frame.style.height = Math.min(900, Math.max(320, doc.documentElement.scrollHeight + 10)) + 'px';
  });
  function select(el) {
    if (sel) sel.classList.remove('ed-sel');
    sel = el; if (el) el.classList.add('ed-sel'); showSel();
  }
  function showSel() {
    $('ft-hint').hidden = !!sel; $('ft-sel').hidden = !sel; if (!sel) return;
    var a = sel.tagName === 'A' ? sel : sel.closest('a');
    $('ft-sel-name').textContent = 'Elemento selezionato: ' + sel.tagName.toLowerCase() + (sel.textContent.trim() ? ' — «' + sel.textContent.trim().slice(0, 40) + '»' : '');
    $('ft-link').hidden = !a;
    if (a) { $('ft-href').value = a.getAttribute('href') || ''; $('ft-blank').checked = a.getAttribute('target') === '_blank'; }
  }
  function linkEl() { return sel && (sel.tagName === 'A' ? sel : sel.closest('a')); }
  $('ft-href').addEventListener('input', function () { var a = linkEl(); if (a && !/^javascript:/i.test(this.value)) { a.setAttribute('href', this.value.trim()); setDirty(true); } });
  $('ft-blank').addEventListener('change', function () {
    var a = linkEl(); if (!a) return;
    if (this.checked) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener noreferrer'); } else { a.removeAttribute('target'); a.removeAttribute('rel'); }
    setDirty(true);
  });
  document.querySelector('.ft-side').addEventListener('click', function (e) {
    var b = e.target.closest('[data-fa]'); if (!b || !sel) return;
    var a = b.getAttribute('data-fa');
    if (a === 'up' && sel.previousElementSibling) sel.parentNode.insertBefore(sel, sel.previousElementSibling);
    else if (a === 'down' && sel.nextElementSibling) sel.parentNode.insertBefore(sel.nextElementSibling, sel);
    else if (a === 'dup') sel.parentNode.insertBefore(sel.cloneNode(true), sel.nextSibling);
    else if (a === 'del') { if (!confirm('Eliminare questo elemento dal piè di pagina?')) return; sel.remove(); sel = null; showSel(); }
    setDirty(true);
  });
  function serialize() {
    var c = root.cloneNode(true);
    c.querySelectorAll('[contenteditable],[spellcheck]').forEach(function (n) { n.removeAttribute('contenteditable'); n.removeAttribute('spellcheck'); });
    c.querySelectorAll('[class]').forEach(function (n) { n.classList.remove('ed-text'); n.classList.remove('ed-sel'); if (!n.getAttribute('class')) n.removeAttribute('class'); });
    return c.outerHTML;
  }
  function currentHtml() { return mode === 'code' ? ta.value : serialize(); }
  function loadFooter() {
    return WK.api('footer.load', { lang: lang }).then(function (j) {
      info = j; ta.value = j.html; build(j.html); setDirty(false);
      $('ft-info').textContent = 'Presente identico in ' + j.pages.length + ' pagine' + (j.others.length ? '; ' + j.others.length + ' pagina/e con una variante diversa (es. home o pagina 404) non vengono toccate.' : '.');
    }).catch(WK.fail);
  }
  function guard() { return !dirty || confirm('Ci sono modifiche non salvate al piè di pagina. Continuare e perderle?'); }
  document.querySelectorAll('[data-lang]').forEach(function (b) {
    b.addEventListener('click', function () {
      if (b.getAttribute('data-lang') === lang || !guard()) return;
      lang = b.getAttribute('data-lang');
      document.querySelectorAll('[data-lang]').forEach(function (x) { x.classList.toggle('on', x === b); });
      loadFooter();
    });
  });
  document.querySelectorAll('[data-mode]').forEach(function (b) {
    b.addEventListener('click', function () {
      var m = b.getAttribute('data-mode'); if (m === mode) return;
      if (m === 'code') { ta.value = serialize(); } else { build(ta.value); }
      mode = m;
      document.querySelectorAll('[data-mode]').forEach(function (x) { x.classList.toggle('on', x === b); });
      $('ft-vis').hidden = m === 'code'; ta.hidden = m !== 'code';
    });
  });
  ta.addEventListener('input', function () { setDirty(true); });
  $('ft-save').addEventListener('click', function () {
    if (!root && mode === 'vis') return;
    if (!confirm('Applicare questo piè di pagina a tutte le pagine (' + lang.toUpperCase() + ')?')) return;
    WK.api('footer.save', { lang: lang, html: currentHtml() }).then(function (j) { WK.toast('Piè di pagina aggiornato su ' + j.updated + ' pagine.', 'ok'); loadFooter(); }).catch(WK.fail);
  });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  loadFooter();

  /* =================== SITEMAP =================== */
  var rows = [], smView = 'table', body = document.querySelector('#sm-table tbody');
  function renderRows() {
    var q = $('sm-q').value.trim().toLowerCase();
    body.innerHTML = '';
    rows.forEach(function (r, i) {
      if (q && (r.title + ' ' + r.path).toLowerCase().indexOf(q) < 0) return;
      var tr = document.createElement('tr');
      tr.innerHTML = '<td><input type="checkbox" data-i="' + i + '" data-k="include"' + (r.include ? ' checked' : '') + ' aria-label="Includi nella sitemap"></td>' +
        '<td><strong>' + WK.esc(r.title) + '</strong><span class="muted mono">' + WK.esc(r.path) + '</span></td><td>' + r.lang.toUpperCase() + '</td>' +
        '<td><input data-i="' + i + '" data-k="priority" value="' + WK.esc(r.priority) + '" inputmode="decimal" class="mini-in" aria-label="Priorità"></td>' +
        '<td><input type="date" data-i="' + i + '" data-k="lastmod" value="' + WK.esc(r.lastmod) + '" class="mini-in wide" aria-label="Ultima modifica"></td>';
      if (!r.include) tr.classList.add('off');
      body.appendChild(tr);
    });
    $('sm-count').textContent = rows.filter(function (r) { return r.include; }).length + ' nella sitemap su ' + rows.length + ' pagine';
  }
  body.addEventListener('input', function (e) {
    var t = e.target, i = t.getAttribute('data-i'); if (i == null) return;
    var k = t.getAttribute('data-k'); rows[i][k] = k === 'include' ? t.checked : t.value;
    if (k === 'include') t.closest('tr').classList.toggle('off', !t.checked);
    $('sm-count').textContent = rows.filter(function (r) { return r.include; }).length + ' nella sitemap su ' + rows.length + ' pagine';
  });
  $('sm-q').addEventListener('input', renderRows);
  function loadSm() { return WK.api('sitemap.load').then(function (j) { rows = j.rows; $('sm-xml').value = j.xml; renderRows(); }).catch(WK.fail); }
  document.querySelectorAll('[data-sm]').forEach(function (b) {
    b.addEventListener('click', function () {
      smView = b.getAttribute('data-sm');
      document.querySelectorAll('[data-sm]').forEach(function (x) { x.classList.toggle('on', x === b); });
      $('sm-table-wrap').hidden = smView !== 'table'; $('sm-xml-wrap').hidden = smView !== 'xml'; $('sm-q').hidden = smView !== 'table';
    });
  });
  $('sm-save').addEventListener('click', function () {
    var p = smView === 'xml' ? WK.api('sitemap.saveXml', { xml: $('sm-xml').value }) : WK.api('sitemap.save', { rows: rows });
    p.then(function (j) { WK.toast('Sitemap salvata: ' + j.count + ' indirizzi.', 'ok'); $('sm-xml').value = j.xml; if (j.rows) { rows = j.rows; renderRows(); } else { loadSm(); } }).catch(WK.fail);
  });
  $('sm-rebuild').addEventListener('click', function () {
    WK.api('sitemap.rebuild').then(function (j) { WK.toast('Sitemap rigenerata: ' + j.count + ' indirizzi.', 'ok'); loadSm(); }).catch(WK.fail);
  });
  loadSm();
})();
