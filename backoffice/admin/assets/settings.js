document.getElementById('f-settings').addEventListener('submit', function (e) {
  e.preventDefault();
  WK.api('settings.save', { base_url: document.getElementById('st-url').value }).then(function () { WK.toast('Impostazioni salvate.', 'ok'); }).catch(WK.fail);
});
