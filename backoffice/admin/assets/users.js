(function () {
  var body = document.querySelector('#u-table tbody'), users = [], m = document.getElementById('m-user');
  var f = { id: u('u-id'), name: u('u-name'), email: u('u-email'), role: u('u-role'), active: u('u-active'), pass: u('u-pass') };
  function u(i) { return document.getElementById(i); }
  function load() {
    WK.api('users.list').then(function (j) {
      users = j.users; body.innerHTML = '';
      users.forEach(function (x) {
        var tr = document.createElement('tr');
        tr.innerHTML = '<td><strong>' + WK.esc(x.name) + '</strong></td><td>' + WK.esc(x.email) + '</td><td>' + (x.role === 'admin' ? 'Amministratore' : 'Redattore') +
          '</td><td>' + (+x.active ? '<span class="badge badge-ok">Attivo</span>' : '<span class="badge badge-err">Disattivato</span>') + '</td><td>' + WK.fmtDate(x.last_login_at) +
          '</td><td class="r"><button class="btn btn-sm" type="button" data-edit="' + x.id + '">Modifica</button> <button class="btn btn-sm btn-danger" type="button" data-del="' + x.id + '">Elimina</button></td>';
        body.appendChild(tr);
      });
    }).catch(WK.fail);
  }
  function openForm(x) {
    f.id.value = x ? x.id : 0; f.name.value = x ? x.name : ''; f.email.value = x ? x.email : ''; f.role.value = x ? x.role : 'editor';
    f.active.checked = x ? +x.active === 1 : true; f.pass.value = ''; f.pass.required = !x;
    document.getElementById('m-user-t').textContent = x ? 'Modifica utente' : 'Nuovo utente'; WK.open(m);
  }
  u('u-new').addEventListener('click', function () { openForm(null); });
  body.addEventListener('click', function (e) {
    var ed = e.target.closest('[data-edit]'), d = e.target.closest('[data-del]');
    if (ed) openForm(users.filter(function (x) { return x.id == ed.getAttribute('data-edit'); })[0]);
    if (d && confirm('Eliminare questo utente?')) WK.api('users.delete', { id: +d.getAttribute('data-del') }).then(function () { WK.toast('Utente eliminato.', 'ok'); load(); }).catch(WK.fail);
  });
  u('f-user').addEventListener('submit', function (e) {
    e.preventDefault();
    WK.api('users.save', { id: +f.id.value, name: f.name.value, email: f.email.value, role: f.role.value, active: f.active.checked, password: f.pass.value })
      .then(function () { WK.close(m); WK.toast('Utente salvato.', 'ok'); load(); }).catch(WK.fail);
  });
  load();
})();
