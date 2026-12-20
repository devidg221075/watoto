<?php
declare(strict_types=1);
require __DIR__ . '/lib/core.php';

send_security_headers();

if (is_installed()) {
    header('Location: login.php');
    exit;
}

$keyFile = ADMIN_DIR . '/storage/install.key.php';
$realKey = is_file($keyFile) ? (string)(require $keyFile) : '';

$checks = [];
$checks[] = ['PHP 8.3 o superiore', PHP_VERSION_ID >= 80300, 'Versione attuale: ' . PHP_VERSION];
foreach (['pdo_mysql' => 'Estensione PDO MySQL', 'mbstring' => 'Estensione mbstring', 'dom' => 'Estensione DOM', 'gd' => 'Estensione GD (elaborazione foto)', 'zip' => 'Estensione zip (backup)', 'fileinfo' => 'Estensione fileinfo'] as $ext => $label) {
    $ok = extension_loaded($ext);
    $checks[] = [$label, $ok, $ok ? 'presente' : 'mancante'];
}
$checks[] = ['Supporto WebP in GD', function_exists('imagewebp'), function_exists('imagewebp') ? 'presente' : 'mancante: le foto verranno salvate in JPG/PNG'];
$writable = [
    'admin/storage' => ADMIN_DIR . '/storage',
    'Cartella del sito' => SITE_ROOT,
    'assets/img' => SITE_ROOT . '/assets/img',
    'en' => SITE_ROOT . '/en',
];
foreach ($writable as $label => $dir) {
    $ok = is_dir($dir) && is_writable($dir);
    $checks[] = ['Scrittura in ' . $label, $ok, $ok ? 'ok' : 'non scrivibile: imposta i permessi (755/775)'];
}
$checks[] = ['Pagine del sito trovate', is_file(SITE_ROOT . '/index.html'), is_file(SITE_ROOT . '/index.html') ? 'index.html presente' : 'index.html non trovato: carica /admin nella cartella del sito'];
$blocking = array_filter($checks, fn($c) => !$c[1] && !str_starts_with($c[0], 'Supporto WebP') && !str_starts_with($c[0], 'Estensione zip') && !str_starts_with($c[0], 'Estensione GD'));

$err = null;
$v = ['key' => '', 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '', 'prefix' => 'wk_',
    'base_url' => 'https://www.watotokenya.org', 'name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) {
        $v[$k] = trim((string)($_POST[$k] ?? ''));
    }
    $dbPass = (string)($_POST['db_pass'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');
    try {
        if ($blocking) {
            throw new RuntimeException('Risolvi prima i requisiti segnati in rosso.');
        }
        if ($realKey === '' || !hash_equals($realKey, strtoupper($v['key']))) {
            throw new RuntimeException('Codice di installazione non corretto.');
        }
        if (!preg_match('~^[A-Za-z0-9_]{1,20}$~', $v['prefix'])) {
            throw new RuntimeException('Il prefisso delle tabelle può contenere solo lettere, numeri e underscore.');
        }
        if ($v['db_name'] === '' || $v['db_user'] === '') {
            throw new RuntimeException('Nome database e utente del database sono obbligatori.');
        }
        if (!preg_match('~^https?://[a-z0-9.-]+(:\d+)?(/[A-Za-z0-9._\~/-]*)?$~i', rtrim($v['base_url'], '/'))) {
            throw new RuntimeException('Indirizzo del sito non valido (es. https://www.watotokenya.org).');
        }
        if ($v['name'] === '' || !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Inserisci nome ed email valida per l’amministratore.');
        }
        if ($pass !== $pass2) {
            throw new RuntimeException('Le due password non coincidono.');
        }
        if ($e = check_password_strength($pass)) {
            throw new RuntimeException($e);
        }
        try {
            $pdo = DB::connect(['host' => $v['db_host'], 'port' => (int)$v['db_port'], 'name' => $v['db_name'], 'user' => $v['db_user'], 'pass' => $dbPass]);
        } catch (PDOException $ex) {
            throw new RuntimeException('Connessione al database non riuscita: ' . $ex->getMessage());
        }
        $p = $v['prefix'];
        $exists = (int)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '{$p}users'")->fetchColumn();
        if ($exists) {
            throw new RuntimeException('Nel database esistono già le tabelle con prefisso «' . $p . '». Scegli un altro prefisso o svuota il database.');
        }
        foreach (DB::schema($p) as $sql) {
            $pdo->exec($sql);
        }
        $st = $pdo->prepare("INSERT INTO `{$p}users` (email, name, role, pass_hash, active, created_at) VALUES (?, ?, 'admin', ?, 1, ?)");
        $st->execute([mb_strtolower($v['email']), $v['name'], password_hash($pass, PASSWORD_DEFAULT), now()]);
        $st = $pdo->prepare("INSERT INTO `{$p}settings` (k, v) VALUES ('base_url', ?), ('installed_at', ?), ('version', ?)");
        $st->execute([rtrim($v['base_url'], '/'), now(), APP_VERSION]);
        $pdo->prepare("INSERT INTO `{$p}changelog` (user_name, action, target, lang, summary, created_at) VALUES (?, 'install', '', '', 'Installazione del back office', ?)")->execute([$v['name'], now()]);

        $cfg = ['db' => ['host' => $v['db_host'], 'port' => (int)$v['db_port'], 'name' => $v['db_name'], 'user' => $v['db_user'], 'pass' => $dbPass, 'prefix' => $p], 'installed' => now()];
        $code = "<?php\n// Generato dall'installazione. Non condividere questo file.\nreturn " . var_export($cfg, true) . ";\n";
        if (@file_put_contents(CFG_FILE, $code, LOCK_EX) === false) {
            throw new RuntimeException('Impossibile scrivere admin/storage/config.php: controlla i permessi della cartella storage.');
        }
        @chmod(CFG_FILE, 0640);
        @unlink($keyFile);
        header('Location: login.php?installed=1');
        exit;
    } catch (Throwable $ex) {
        $err = $ex->getMessage();
    }
}
?><!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Installazione — Back office Watoto Kenya</title>
<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="auth-body">
<main class="install-card">
  <img class="auth-logo" src="../assets/img/logo-watoto-odv.webp" alt="Watoto Kenya ODV" width="120" height="93">
  <h1>Installazione del back office</h1>
  <p class="muted">Poche informazioni e il pannello è pronto. Serve un database MySQL/MariaDB già creato dal tuo pannello di hosting.</p>

  <?php if ($err): ?><div class="alert alert-err" role="alert"><?= e($err) ?></div><?php endif; ?>

  <section class="req">
    <h2>1. Controllo del server</h2>
    <ul class="req-list">
      <?php foreach ($checks as [$label, $ok, $note]): ?>
        <li class="<?= $ok ? 'ok' : 'ko' ?>"><span class="dot" aria-hidden="true"></span><strong><?= e($label) ?></strong><small><?= e($note) ?></small></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <form method="post" autocomplete="off" class="stack">
    <h2>2. Codice di installazione</h2>
    <label>Codice (te l’ho comunicato insieme al pacchetto)
      <input name="key" value="<?= e($v['key']) ?>" required placeholder="WK-XXXX-XXXX-XXXX" autocomplete="off" spellcheck="false">
    </label>

    <h2>3. Database</h2>
    <div class="grid2">
      <label>Host <input name="db_host" value="<?= e($v['db_host']) ?>" required></label>
      <label>Porta <input name="db_port" value="<?= e($v['db_port']) ?>" required inputmode="numeric"></label>
    </div>
    <label>Nome del database <input name="db_name" value="<?= e($v['db_name']) ?>" required></label>
    <div class="grid2">
      <label>Utente del database <input name="db_user" value="<?= e($v['db_user']) ?>" required autocomplete="off"></label>
      <label>Password del database <input type="password" name="db_pass" autocomplete="new-password"></label>
    </div>
    <label>Prefisso delle tabelle <input name="prefix" value="<?= e($v['prefix']) ?>" required maxlength="20"></label>

    <h2>4. Sito</h2>
    <label>Indirizzo pubblico del sito <input name="base_url" value="<?= e($v['base_url']) ?>" required placeholder="https://www.watotokenya.org"></label>
    <p class="hint">Serve per sitemap, indirizzi canonici e anteprime social. Deve coincidere con quello già presente nelle pagine.</p>

    <h2>5. Primo amministratore</h2>
    <div class="grid2">
      <label>Nome e cognome <input name="name" value="<?= e($v['name']) ?>" required autocomplete="off"></label>
      <label>Email (sarà il nome utente) <input type="email" name="email" value="<?= e($v['email']) ?>" required autocomplete="off"></label>
    </div>
    <div class="grid2">
      <label>Password <input type="password" name="password" required minlength="10" autocomplete="new-password"></label>
      <label>Ripeti la password <input type="password" name="password2" required minlength="10" autocomplete="new-password"></label>
    </div>
    <p class="hint">Almeno 10 caratteri, con lettere e numeri.</p>

    <button class="btn btn-primary" type="submit"<?= $blocking ? ' disabled' : '' ?>>Installa il back office</button>
  </form>
</main>
</body>
</html>
