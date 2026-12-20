(function () {
  'use strict';
  var $ = function (i) { return document.getElementById(i); };
  var root = $('editor');
  var path = root.getAttribute('data-path'), lang = root.getAttribute('data-lang');
  var frame = $('ed-frame'), refFrame = $('ed-ref');
  var doc = null, main = null, sel = null, dirty = false, previewing = false;
  var info = null, undo = [], redo = [], lastSnap = '', seoImgChanged = false, savedRange = null, pagesCache = null;
  var pre = path.indexOf('/') >= 0 ? '../' : '';          // prefisso relativo per i file del sito
  var siteBase = new URL('../' + (path.indexOf('/') >= 0 ? path.replace(/[^/]+$/, '') : ''), location.href).href;
  var frameCss = new URL('assets/frame.css', location.href).href;

  var LEAF_TAGS = /^(H[1-6]|P|LI|FIGCAPTION|BLOCKQUOTE|TD|TH|DT|DD|SUMMARY|DIV|SPAN|A|BUTTON|LABEL|SMALL)$/;
  var BLOCKS = 'p,h1,h2,h3,h4,h5,h6,li,ul,ol,div,section,article,table,figure,blockquote,img,svg,form,iframe,details,button,input,select,textarea,video';

  function setDirty(v) { dirty = v; $('ed-dirty').hidden = !v; }
  function srcdoc(i) {
    return '<!doctype html><html lang="' + WK.esc(i.meta.lang) + '"><head><meta charset="utf-8"><base href="' + WK.esc(i.base) + '">' +
      i.styles.map(function (s) { return '<link rel="stylesheet" href="' + WK.esc(s) + '">'; }).join('') +
      '<link rel="stylesheet" href="' + WK.esc(frameCss) + '"></head><body>' + i.main_open + i.main + '</main></body></html>';
  }
  function lockedEl(el) { return el.closest && el.closest('.ed-locked'); }

  /* ---------- preparazione del documento nel frame ---------- */
  function prepare() {
    main = doc.querySelector('main') || doc.body;
    // slide della home: gestite dal modulo Slide
    main.querySelectorAll('img.hero-slide').forEach(function (img) {
      var box = img.parentElement && img.parentElement !== main ? img.parentElement : img;
      box.classList.add('ed-locked');
    });
    main.querySelectorAll('img').forEach(function (im) { if (!lockedEl(im)) im.classList.add('ed-img'); });
    var all = main.querySelectorAll('*');
    for (var k = 0; k < all.length; k++) {
      var el = all[k];
      if (!LEAF_TAGS.test(el.tagName) || lockedEl(el) || el.closest('.ed-text') || el.closest('svg')) continue;
      if (el.querySelector(BLOCKS)) continue;
      if (/^(DIV|SPAN|A|BUTTON|LABEL|SMALL)$/.test(el.tagName)) {
        var has = Array.prototype.some.call(el.childNodes, function (n) { return n.nodeType === 3 && n.nodeValue.trim(); });
        if (!has) continue;
      } else if (!el.textContent.trim() && !el.querySelector('br')) { /* anche i vuoti restano modificabili */ }
      el.classList.add('ed-text');
      if (!previewing) { el.setAttribute('contenteditable', 'true'); el.setAttribute('spellcheck', 'true'); }
    }
    $('el-home').hidden = !info.is_home;
  }
  function serialize() {
    var c = main.cloneNode(true);
    c.querySelectorAll('[contenteditable],[spellcheck]').forEach(function (n) { n.removeAttribute('contenteditable'); n.removeAttribute('spellcheck'); });
    c.querySelectorAll('[class]').forEach(function (n) {
      ['ed-text', 'ed-sel', 'ed-img', 'ed-locked'].forEach(function (k) { n.classList.remove(k); });
      if (!n.getAttribute('class')) n.removeAttribute('class');
    });
    return c.innerHTML;
  }
  function snap(force) {
    var s = serialize();
    if (!force && s === lastSnap) return;
    undo.push(lastSnap); if (undo.length > 80) undo.shift();
    redo = []; lastSnap = s; setDirty(true); updUR();
  }
  function updUR() { $('ed-undo').disabled = !undo.length; $('ed-redo').disabled = !redo.length; }
  function restoreSnap(html) {
    main.innerHTML = html; lastSnap = html; select(null); prepare(); setDirty(true); updUR();
  }

  /* ---------- selezione ---------- */
  function select(el) {
    if (sel) sel.classList.remove('ed-sel');
    sel = el;
    var infoBox = $('el-info');
    if (!el || el === main || el === doc.body) { sel = null; infoBox.hidden = true; $('el-hint').hidden = false; return; }
    el.classList.add('ed-sel');
    $('el-hint').hidden = true; infoBox.hidden = false;
    var crumbs = $('el-crumbs'); crumbs.innerHTML = '';
    var chain = [], n = el;
    while (n && n !== main) { chain.unshift(n); n = n.parentElement; }
    chain.slice(-5).forEach(function (n2) {
      var b = document.createElement('button'); b.type = 'button';
      b.textContent = n2.tagName.toLowerCase() + (n2.classList.length && n2.classList[0].indexOf('ed-') !== 0 ? '.' + n2.classList[0] : '');
      if (n2 === el) b.className = 'cur';
      b.addEventListener('click', function () { select(n2); });
      crumbs.appendChild(b);
    });
    var isImg = el.tagName === 'IMG';
    $('el-img').hidden = !isImg;
    if (isImg) { $('el-img-prev').src = el.src; $('el-img-alt').value = el.getAttribute('alt') || ''; }
    var a = el.tagName === 'A' ? el : el.closest('a');
    $('el-link').hidden = !a;
    if (a) { $('el-link-href').value = a.getAttribute('href') || ''; $('el-link-blank').checked = a.getAttribute('target') === '_blank'; $('el-link-page').value = ''; }
    var lockedAnc = !!el.querySelector('.ed-locked') || !!lockedEl(el);
    $('el-actions').querySelectorAll('button').forEach(function (b) { b.disabled = lockedAnc; });
  }
  function bindFrame() {
    doc.addEventListener('click', function (e) {
      var t = e.target; if (!t.closest) return;
      if (t.closest('a')) e.preventDefault();
      if (previewing) return;
      if (lockedEl(t)) { select(null); return WK.toast('Le slide in alto si gestiscono dal menu «Slide».'); }
      var img = t.closest('img'), leaf = t.closest('.ed-text');
      select(img || leaf || t);
    });
    doc.addEventListener('input', function () { clearTimeout(bindFrame.t); bindFrame.t = setTimeout(snap, 600); });
    doc.addEventListener('focusout', function () { snap(); });
    doc.addEventListener('keydown', function (e) {
      var t = e.target;
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); return; }
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !e.shiftKey) { e.preventDefault(); doUndo(); return; }
      if ((e.ctrlKey || e.metaKey) && (e.key.toLowerCase() === 'y' || (e.key.toLowerCase() === 'z' && e.shiftKey))) { e.preventDefault(); doRedo(); return; }
      if (e.key === 'Enter' && t.classList && t.classList.contains('ed-text') && t.tagName !== 'LI') {
        e.preventDefault(); doc.execCommand('insertLineBreak');
      }
    });
    doc.addEventListener('paste', function (e) {
      if (!e.target.closest || !e.target.closest('.ed-text')) return;
      e.preventDefault();
      var txt = (e.clipboardData || window.clipboardData).getData('text/plain');
      doc.execCommand('insertText', false, txt.replace(/\r?\n+/g, ' '));
    });
    doc.addEventListener('drop', function (e) { e.preventDefault(); });
    doc.addEventListener('selectionchange', updFloat);
    doc.addEventListener('scroll', function () { $('floatbar').hidden = true; }, true);
  }
  function updFloat() {
    var fb = $('floatbar'), s = doc.getSelection();
    if (previewing || !s || s.rangeCount === 0 || s.isCollapsed) { fb.hidden = true; return; }
    var r = s.getRangeAt(0), leaf = (r.commonAncestorContainer.nodeType === 1 ? r.commonAncestorContainer : r.commonAncestorContainer.parentElement);
    if (!leaf || !leaf.closest('.ed-text')) { fb.hidden = true; return; }
    var rect = r.getBoundingClientRect(), fr = frame.getBoundingClientRect();
    fb.hidden = false;
    fb.style.top = Math.max(8, fr.top + rect.top - 46) + 'px';
    fb.style.left = Math.max(8, Math.min(window.innerWidth - 220, fr.left + rect.left)) + 'px';
  }
  $('floatbar').addEventListener('mousedown', function (e) { e.preventDefault(); });
  $('floatbar').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var c = b.getAttribute('data-cmd');
    if (c === 'bold' || c === 'italic' || c === 'unlink') doc.execCommand(c);
    else if (c === 'clear') doc.execCommand('removeFormat');
    else if (c === 'link') {
      var s = doc.getSelection(); savedRange = s.rangeCount ? s.getRangeAt(0).cloneRange() : null;
      var a = s.anchorNode && (s.anchorNode.nodeType === 1 ? s.anchorNode : s.anchorNode.parentElement).closest('a');
      $('link-url').value = a ? a.getAttribute('href') : ''; $('link-blank').checked = !!a && a.getAttribute('target') === '_blank';
      fillPages($('link-page')); WK.open('m-link');
    }
    snap();
  });
  $('link-page').addEventListener('change', function () { if (this.value) $('link-url').value = this.value; });
  $('link-apply').addEventListener('click', function () {
    var u = $('link-url').value.trim();
    if (!/^(https?:\/\/|mailto:|tel:|#|\.\.\/|[a-z0-9._\/-]+\.html|[a-z0-9._\/-]+$)/i.test(u) || /^javascript:/i.test(u)) return WK.toast('Indirizzo non valido.', 'err');
    WK.close('m-link');
    var s = doc.getSelection(); s.removeAllRanges(); if (savedRange) s.addRange(savedRange);
    doc.execCommand('createLink', false, u);
    var blank = $('link-blank').checked;
    var el = s.anchorNode && (s.anchorNode.nodeType === 1 ? s.anchorNode : s.anchorNode.parentElement);
    var leaf = el && el.closest('.ed-text');
    (leaf || main).querySelectorAll('a[href="' + u.replace(/"/g, '\\"') + '"]').forEach(function (a) {
      if (blank) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener'); } else { a.removeAttribute('target'); if (/^rel=noopener$/.test('rel=' + (a.getAttribute('rel') || ''))) a.removeAttribute('rel'); }
    });
    snap();
  });

  /* ---------- pannello elemento ---------- */
  function fillPages(selEl) {
    if (selEl.options.length > 1) return;
    (pagesCache ? Promise.resolve(pagesCache) : WK.api('pages.list').then(function (j) { return pagesCache = j.pages; })).then(function (list) {
      list.filter(function (p) { return p.lang === lang; }).forEach(function (p) {
        var rel = p.path, mine = path.indexOf('/') >= 0 ? path.replace(/[^/]+$/, '') : '';
        if (mine && rel.indexOf(mine) === 0) rel = rel.slice(mine.length);
        var o = document.createElement('option'); o.value = rel; o.textContent = p.title + ' (' + p.path + ')'; selEl.appendChild(o);
      });
    });
  }
  $('el-link-page').addEventListener('focus', function () { fillPages(this); });
  $('el-link-page').addEventListener('change', function () { if (this.value) { $('el-link-href').value = this.value; $('el-link-href').dispatchEvent(new Event('input')); } });
  $('el-link-href').addEventListener('input', function () {
    if (!sel) return; var a = sel.tagName === 'A' ? sel : sel.closest('a'); if (!a) return;
    var v = this.value.trim(); if (/^javascript:/i.test(v)) return;
    a.setAttribute('href', v); snap();
  });
  $('el-link-blank').addEventListener('change', function () {
    if (!sel) return; var a = sel.tagName === 'A' ? sel : sel.closest('a'); if (!a) return;
    if (this.checked) { a.setAttribute('target', '_blank'); a.setAttribute('rel', 'noopener'); } else { a.removeAttribute('target'); a.removeAttribute('rel'); }
    snap();
  });
  $('el-img-alt').addEventListener('input', function () { if (sel && sel.tagName === 'IMG') { sel.setAttribute('alt', this.value); snap(); } });
  $('el-img-pick').addEventListener('click', function () {
    var target = sel; if (!target || target.tagName !== 'IMG') return;
    WK.pickImage(function (f) {
      target.setAttribute('src', pre + f.path); target.removeAttribute('srcset'); target.removeAttribute('sizes');
      if (f.w) { target.setAttribute('width', f.w); target.setAttribute('height', f.h); }
      $('el-img-prev').src = target.src; snap(true);
    });
  });
  $('seo-img-pick').addEventListener('click', function () {
    WK.pickImage(function (f) { $('seo-img').value = f.path; seoImg(f.path); seoImgChanged = true; setDirty(true); });
  });
  function seoImg(p) { var im = $('seo-img-prev'); im.hidden = !p; if (p) im.src = new URL('../' + p, location.href).href; }

  $('el-actions').addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b || !sel) return;
    var a = b.getAttribute('data-act'), el = sel;
    if (a === 'up' && el.previousElementSibling) el.parentNode.insertBefore(el, el.previousElementSibling);
    else if (a === 'down' && el.nextElementSibling) el.parentNode.insertBefore(el.nextElementSibling, el);
    else if (a === 'dup') { var c = el.cloneNode(true); c.classList.remove('ed-sel'); el.parentNode.insertBefore(c, el.nextSibling); }
    else if (a === 'del') { if (!confirm('Eliminare questo elemento?')) return; el.remove(); select(null); }
    else if (a === 'html') { var cl = el.cloneNode(true); cl.classList.remove('ed-sel'); cl.querySelectorAll('[contenteditable]').forEach(function (n) { n.removeAttribute('contenteditable'); }); $('html-area').value = cl.outerHTML.replace(/\sclass="(ed-text|ed-img|)"/g, ''); WK.open('m-html'); return; }
    snap(true); if (sel && sel.isConnected) select(sel);
  });
  $('html-apply').addEventListener('click', function () {
    if (!sel) return;
    var t = doc.createElement('template'); t.innerHTML = $('html-area').value.trim();
    if (!t.content.firstElementChild) return WK.toast('Codice vuoto o non valido.', 'err');
    t.content.querySelectorAll('script,style,iframe,object,embed,base,meta,link').forEach(function (n) { n.remove(); });
    t.content.querySelectorAll('*').forEach(function (n) { Array.prototype.slice.call(n.attributes).forEach(function (at) { if (/^on/i.test(at.name) || at.name === 'style') n.removeAttribute(at.name); }); });
    sel.replaceWith(t.content); WK.close('m-html'); select(null); prepare(); snap(true);
  });

  var TPL = {
    p: '<p>Nuovo paragrafo: scrivi qui il testo.</p>', h2: '<h2>Nuovo titolo</h2>', h3: '<h3>Nuovo sottotitolo</h3>',
    ul: '<ul><li>Prima voce</li><li>Seconda voce</li></ul>', btn: '<p><a class="btn" href="contatti.html">Testo del pulsante</a></p>',
    section: '<section class="wrap"><h2>Titolo della sezione</h2><p>Scrivi qui il testo della sezione.</p></section>'
  };
  function insertNode(node) {
    var ref = sel && sel.isConnected ? sel : null;
    if (ref && ref.closest('.ed-locked')) ref = null;
    if (ref && ref.tagName === 'LI') ref = ref.parentElement;
    while (ref && ref.parentElement && ref.parentElement !== main && /^(A|SPAN|B|I|STRONG|EM|SMALL|BR)$/.test(ref.tagName)) ref = ref.parentElement;
    if (ref && ref.parentElement) ref.parentNode.insertBefore(node, ref.nextSibling); else main.appendChild(node);
    prepare(); snap(true); node.scrollIntoView({ block: 'center' });
    select(node.nodeType === 1 ? node : null);
  }
  document.querySelectorAll('[data-ins]').forEach(function (b) {
    b.addEventListener('click', function () {
      var k = b.getAttribute('data-ins');
      if (k === 'img') return WK.pickImage(function (f) {
        var im = doc.createElement('img'); im.setAttribute('src', pre + f.path); im.setAttribute('alt', ''); im.setAttribute('loading', 'lazy');
        if (f.w) { im.setAttribute('width', f.w); im.setAttribute('height', f.h); }
        insertNode(im);
      });
      var t = doc.createElement('template'); t.innerHTML = TPL[k];
      var node = t.content.firstElementChild;
      if (k === 'section') { /* inserisci dopo la sezione di primo livello corrente */
        var top = sel && sel.isConnected ? sel : null; while (top && top.parentElement && top.parentElement !== main) top = top.parentElement; sel = top;
      }
      insertNode(node);
    });
  });

  /* ---------- schede ---------- */
  function tab(id) {
    document.querySelectorAll('.tab').forEach(function (t) { var on = t.id === 'tab-' + id; t.classList.toggle('on', on); t.setAttribute('aria-selected', on); });
    ['el', 'seo', 'ver'].forEach(function (k) { $('pn-' + k).hidden = k !== id; });
  }
  document.querySelectorAll('.tab').forEach(function (t) { t.addEventListener('click', function () { tab(t.id.slice(4)); }); });

  /* ---------- SEO ---------- */
  function serp() {
    var t = $('seo-title').value, d = $('seo-desc').value;
    $('serp-title').textContent = t; $('serp-desc').textContent = d;
    $('serp-url').textContent = (info.meta.url || '') ;
    var tn = $('seo-title-n'), dn = $('seo-desc-n');
    tn.textContent = ' ' + t.length + ' / 60 consigliati'; tn.classList.toggle('bad', t.length > 70 || !t.length);
    dn.textContent = ' ' + d.length + ' / 160 consigliati'; dn.classList.toggle('bad', d.length > 200 || !d.length);
  }
  ['seo-title', 'seo-desc'].forEach(function (i) { $(i).addEventListener('input', function () { serp(); setDirty(true); }); });

  /* ---------- versioni ---------- */
  function renderVer(list) {
    var ul = $('ver-list'); ul.innerHTML = '';
    if (!list.length) ul.innerHTML = '<li class="muted">Nessuna versione salvata ancora.</li>';
    list.forEach(function (r) {
      var li = document.createElement('li');
      li.innerHTML = '<span><strong>' + WK.fmtDate(r.created_at) + '</strong><br><span class="muted small">' + WK.esc(r.user_name || '—') + (r.note ? ' · ' + WK.esc(r.note) : '') + '</span></span>' +
        '<span class="el-actions"><button type="button" class="btn btn-sm" data-view="' + r.id + '">Vedi</button><button type="button" class="btn btn-sm" data-restore="' + r.id + '">Ripristina</button></span>';
      ul.appendChild(li);
    });
  }
  $('ver-list').addEventListener('click', function (e) {
    var v = e.target.closest('[data-view]'), r = e.target.closest('[data-restore]');
    if (v) WK.api('page.versionHtml', { revision: +v.getAttribute('data-view') }).then(function (j) {
      showRef({ meta: { lang: lang }, base: siteBase, styles: j.styles.map(abs), main_open: '<main>', main: j.main }, 'Versione precedente (sola lettura)');
    }).catch(WK.fail);
    if (r && confirm('Ripristinare questa versione? Quella attuale resta comunque nello storico.' + (dirty ? '\nLe modifiche non salvate andranno perse.' : ''))) {
      WK.api('page.restore', { path: path, revision: +r.getAttribute('data-restore') }).then(function () { setDirty(false); location.reload(); }).catch(WK.fail);
    }
  });
  function abs(h) { return /^https?:/.test(h) ? h : new URL(h, siteBase).href; }

  /* ---------- confronto ---------- */
  function showRef(i, label) {
    $('ed-ref-label').textContent = label; $('ed-ref-wrap').hidden = false; $('ed-compare').setAttribute('aria-pressed', 'true');
    refFrame.srcdoc = srcdoc(i);
  }
  $('ed-compare').addEventListener('click', function () {
    if (!$('ed-ref-wrap').hidden) { $('ed-ref-wrap').hidden = true; this.setAttribute('aria-pressed', 'false'); return; }
    if (!info.pair) return;
    WK.api('page.load', { path: info.pair.path }).then(function (j) {
      showRef({ meta: { lang: j.meta.lang }, base: new URL('../' + j.dir, location.href).href, styles: j.styles.map(function (s) { return new URL(s, new URL('../' + j.dir, location.href)).href; }), main_open: j.main_open, main: j.main },
        'Traduzione ' + j.meta.lang.toUpperCase() + ': ' + (j.meta.h1 || j.meta.path));
    }).catch(WK.fail);
  });
  $('ed-preview').addEventListener('click', function () {
    previewing = !previewing; this.setAttribute('aria-pressed', previewing); select(null);
    main.querySelectorAll('.ed-text').forEach(function (n) { if (previewing) n.removeAttribute('contenteditable'); else n.setAttribute('contenteditable', 'true'); });
    doc.body.classList.toggle('ed-previewing', previewing);
  });

  /* ---------- undo / redo / salva ---------- */
  function doUndo() { if (!undo.length) return; redo.push(serialize()); restoreSnap(undo.pop()); }
  function doRedo() { if (!redo.length) return; undo.push(serialize()); restoreSnap(redo.pop()); }
  $('ed-undo').addEventListener('click', doUndo); $('ed-redo').addEventListener('click', doRedo);
  function save() {
    snap();
    var btn = $('ed-save'); btn.disabled = true;
    var data = { path: path, main: serialize(), title: $('seo-title').value, description: $('seo-desc').value };
    if (seoImgChanged) data.og_image = $('seo-img').value;
    WK.api('page.save', data).then(function (j) {
      setDirty(false); seoImgChanged = false; renderVer(j.revisions);
      WK.toast(j.changed ? 'Pagina salvata e pubblicata sul sito.' : 'Nessuna modifica da salvare.', 'ok');
    }).catch(WK.fail).then(function () { btn.disabled = false; });
  }
  $('ed-save').addEventListener('click', save);
  document.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
  document.querySelectorAll('[data-nav]').forEach(function (a) { a.addEventListener('click', function (e) { if (dirty && !confirm('Ci sono modifiche non salvate. Uscire comunque?')) e.preventDefault(); }); });

  /* ---------- avvio ---------- */
  WK.api('page.load', { path: path }).then(function (j) {
    info = j; info.base = siteBase;
    info.meta.url = (root.getAttribute('data-site') || '') + '/' + path;
    $('seo-title').value = j.meta.title; $('seo-desc').value = j.meta.description;
    var og = (j.meta.og_image || '').replace(/^https?:\/\/[^\/]+\//, ''); $('seo-img').value = og; seoImg(og);
    renderVer(j.revisions); serp();
    var styles = j.styles.map(abs);
    frame.addEventListener('load', function onl() {
      frame.removeEventListener('load', onl);
      doc = frame.contentDocument; prepare(); bindFrame(); lastSnap = serialize(); updUR();
      $('ed-loading').hidden = true;
    });
    frame.srcdoc = srcdoc({ meta: j.meta, base: siteBase, styles: styles, main_open: j.main_open, main: j.main });
  }).catch(function (e) { $('ed-loading').textContent = e.message; WK.fail(e); });
})();
