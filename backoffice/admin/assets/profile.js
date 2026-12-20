document.getElementById('f-profile').addEventListener('submit', function (e) {
  e.preventDefault();
  WK.api('profile.save', { name: document.getElementById('pf-name').value, current: document.getElementById('pf-cur').value, password: document.getElementById('pf-new').value })
    .then(function () { WK.toast('Profilo aggiornato.', 'ok'); document.getElementById('pf-cur').value = ''; document.getElementById('pf-new').value = ''; }).catch(WK.fail);
});
