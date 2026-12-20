(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name="csrf"]') || {}).content || '';
  var WK = window.WK = {};
  WK.csrf = csrf;
  WK.esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  WK.toast = function (msg, type) {
    var box = document.getElementById('toasts');
    if (!box) return;
    var t = document.createElement('div');
    t.className = 'toast ' + (type || '');
    t.textContent = msg;
    box.appendChild(t);
    setTimeout(function () { t.remove(); }, type === 'err' ? 7000 : 3500);
  };
  function handle(res) {
    return res.text().then(function (txt) {
      var j;
      try { j = JSON.parse(txt); } catch (e) { throw new Error('Risposta non valida dal server.'); }
      if (!res.ok || !j.ok) {
        if (j && j.login) { location.href = 'login.php'; }
        throw new Error((j && j.error) || 'Errore ' + res.status);
      }
      return j;
    });
  }
  WK.api = function (action, data) {
    return fetch('api.php?a=' + encodeURIComponent(action), {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify(data || {})
    }).then(handle);
  };
  WK.upload = function (action, file) {
    var fd = new FormData();
    fd.append('file', file);
    return fetch('api.php?a=' + encodeURIComponent(action), {
      method: 'POST', credentials: 'same-origin', headers: { 'X-CSRF-Token': csrf }, body: fd
    }).then(handle);
  };
  WK.fail = function (e) { WK.toast(e && e.message ? e.message : String(e), 'err'); };
  WK.fmtSize = function (n) {
    if (n > 1048576) return (n / 1048576).toFixed(1).replace('.', ',') + ' MB';
    return Math.max(1, Math.round(n / 1024)) + ' KB';
  };
  WK.fmtDate = function (s) {
    if (!s) return '—';
    var d = new Date(String(s).replace(' ', 'T'));
    return isNaN(d) ? s : d.toLocaleString('it-IT', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
  };
  var lastFocus = null;
  WK.open = function (id) {
    var m = typeof id === 'string' ? document.getElementById(id) : id;
    lastFocus = document.activeElement;
    m.hidden = false;
    var f = m.querySelector('input:not([type=hidden]):not([hidden]),textarea,select,button.btn');
    if (f) setTimeout(function () { f.focus(); }, 30);
  };
  WK.close = function (id) {
    var m = typeof id === 'string' ? document.getElementById(id) : id;
    m.hidden = true;
    if (lastFocus && lastFocus.focus) lastFocus.focus();
  };
  document.addEventListener('click', function (e) {
    var c = e.target.closest('[data-close]');
    if (c) { WK.close(c.closest('.modal')); }
    if (e.target.classList && e.target.classList.contains('modal')) { WK.close(e.target); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var m = Array.prototype.filter.call(document.querySelectorAll('.modal'), function (x) { return !x.hidden; }).pop();
      if (m) WK.close(m);
    }
  });
  // menu laterale
  var app = document.body;
  try { if (localStorage.getItem('wk-collapsed') === '1') app.classList.add('collapsed'); } catch (e) {}
  var cb = document.getElementById('collapse-menu');
  if (cb) cb.addEventListener('click', function () {
    app.classList.toggle('collapsed');
    try { localStorage.setItem('wk-collapsed', app.classList.contains('collapsed') ? '1' : '0'); } catch (e) {}
  });
  var mo = document.getElementById('menu-open');
  if (mo) mo.addEventListener('click', function () { app.classList.toggle('menu-on'); });
  document.getElementById('content') && document.getElementById('content').addEventListener('click', function () { app.classList.remove('menu-on'); });
  WK.debounce = function (fn, ms) { var t; return function () { var a = arguments, s = this; clearTimeout(t); t = setTimeout(function () { fn.apply(s, a); }, ms); }; };
})();
