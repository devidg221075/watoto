<?php
declare(strict_types=1);
layout_start('Utenti', 'users', ['h1' => 'Utenti del back office', 'crumb' => 'Utenti']);
?>
<p class="lead">Chi può accedere al pannello. Gli <strong>amministratori</strong> gestiscono anche utenti e impostazioni; i <strong>redattori</strong> modificano contenuti, foto e notizie.</p>
<div class="bar"><button class="btn btn-primary" type="button" id="u-new"><?= icon('plus', 16) ?> Nuovo utente</button></div>
<div class="card table-card"><table class="tbl" id="u-table"><thead><tr><th>Nome</th><th>Email</th><th>Ruolo</th><th>Stato</th><th>Ultimo accesso</th><th class="r"></th></tr></thead><tbody></tbody></table></div>

<div class="modal" id="m-user" hidden role="dialog" aria-modal="true" aria-labelledby="m-user-t">
  <div class="modal-card">
    <header><h2 id="m-user-t">Utente</h2><button type="button" class="x" data-close aria-label="Chiudi">×</button></header>
    <form id="f-user" class="stack" autocomplete="off">
      <input type="hidden" id="u-id">
      <label>Nome e cognome <input id="u-name" required></label>
      <label>Email <input type="email" id="u-email" required></label>
      <label>Ruolo <select id="u-role"><option value="editor">Redattore</option><option value="admin">Amministratore</option></select></label>
      <label class="check"><input type="checkbox" id="u-active" checked> Account attivo</label>
      <label>Password <input type="password" id="u-pass" autocomplete="new-password" placeholder="(lascia vuoto per non cambiarla)"></label>
      <p class="hint">Almeno 10 caratteri, con lettere e numeri.</p>
      <footer><button type="button" class="btn" data-close>Annulla</button><button type="submit" class="btn btn-primary">Salva</button></footer>
    </form>
  </div>
</div>
<?php layout_end(['users.js']); ?>
