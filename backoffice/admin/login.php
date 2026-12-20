<?php
declare(strict_types=1);
require __DIR__ . '/lib/core.php';

send_security_headers();
if (!is_installed()) {
    header('Location: install.php');
    exit;
}
start_session();
if (current_user()) {
    header('Location: index.php');
    exit;
}
$err = null;
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = (string)($_POST['email'] ?? '');
    if (!csrf_check($_POST['_csrf'] ?? null)) {
        $err = 'Sessione scaduta: riprova.';
    } else {
        $err = attempt_login($email, (string)($_POST['password'] ?? ''));
        if ($err === null) {
            header('Location: index.php');
            exit;
        }
    }
}
?><!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Accesso — Back office Watoto Kenya</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="auth-body">
<main class="login-card">
  <img class="auth-logo" src="../assets/img/logo-watoto-odv.webp" alt="Watoto Kenya ODV" width="120" height="93">
  <h1>Accedi al back office</h1>
  <?php if (!empty($_GET['installed'])): ?><div class="alert alert-ok" role="status">Installazione completata. Accedi con l’account creato.</div><?php endif; ?>
  <?php if ($err): ?><div class="alert alert-err" role="alert"><?= e($err) ?></div><?php endif; ?>
  <form method="post" class="stack">
    <?= csrf_field() ?>
    <label>Email <input type="email" name="email" value="<?= e($email) ?>" required autofocus autocomplete="username"></label>
    <label>Password <input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary" type="submit">Accedi</button>
  </form>
  <p class="muted small">Area riservata a chi gestisce il sito dell’associazione.</p>
</main>
</body>
</html>
