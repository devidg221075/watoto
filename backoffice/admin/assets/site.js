(function () {
  var ta = document.getElementById('ft-html'), info = document.getElementById('ft-info'), lang = 'it';
  function load() {
    WK.api('footer.load', { lang: lang }).then(function (j) {
      ta.value = j.html;
      info.textContent = 'Presente identico in ' + j.pages.length + ' pagine' + (j.others.length ? '; ' + j.others.length + ' variante/i diverse non vengono toccate.' : '.');
    }).catch(WK.fail);
  }
  document.querySelectorAll('[data-lang]').forEach(function (b) {
    b.addEventListener('click', function () {
      lang = b.getAttribute('data-lang');
      document.querySelectorAll('[data-lang]').forEach(function (x) { x.classList.toggle('on', x === b); });
      load();
    });
  });
  document.getElementById('ft-save').addEventListener('click', function () {
    if (!confirm('Applicare questo piè di pagina a tutte le pagine (' + lang.toUpperCase() + ')?')) return;
    WK.api('footer.save', { lang: lang, html: ta.value }).then(function (j) { WK.toast('Aggiornato su ' + j.updated + ' pagine.', 'ok'); load(); }).catch(WK.fail);
  });
  document.getElementById('sm-rebuild').addEventListener('click', function () {
    WK.api('sitemap.rebuild').then(function (j) { WK.toast('Sitemap rigenerata: ' + j.count + ' indirizzi.', 'ok'); }).catch(WK.fail);
  });
  load();
})();
