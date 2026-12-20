<?php
declare(strict_types=1);
layout_start('Il mio profilo', 'profile', ['h1' => 'Il mio profilo', 'crumb' => 'Profilo']);
?>
<form class="card form-card stack" id="f-profile" autocomplete="off">
  <label>Nome <input id="pf-name" value="<?= e($user['name']) ?>" required></label>
  <label>Email <input value="<?= e($user['email']) ?>" disabled></label>
  <h2>Cambia password</h2>
  <p class="hint">Lascia vuoto per non cambiarla. Almeno 10 caratteri, con lettere e numeri.</p>
  <label>Password attuale <input type="password" id="pf-cur" autocomplete="current-password"></label>
  <label>Nuova password <input type="password" id="pf-new" autocomplete="new-password" minlength="10"></label>
  <button class="btn btn-primary" type="submit">Salva</button>
</form>
<?php layout_end(['profile.js']); ?>
