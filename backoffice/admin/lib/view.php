<?php
declare(strict_types=1);

function icon(string $name, int $s = 20): string
{
    $paths = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'pages' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
        'slides' => '<path d="M5 4l14 8-14 8z"/>',
        'photo' => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-8 8"/>',
        'folder' => '<path d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/>',
        'news' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9h10M7 13h6M7 17h4"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'euro' => '<circle cx="12" cy="12" r="9"/><path d="M15 9a4 4 0 100 6M7 11h6M7 13.5h6"/>',
        'history' => '<path d="M3 12a9 9 0 109-9 9 9 0 00-7 3.4L3 9"/><path d="M3 3v6h6M12 7v5l3 2"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0113 0M16 4.5a3.5 3.5 0 010 7M18 14a6 6 0 013.5 5.5"/>',
        'gear' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'arrow' => '<path d="M7 17L17 7M8 7h9v9"/>',
        'left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'logout' => '<path d="M9 4H5a2 2 0 00-2 2v12a2 2 0 002 2h4M16 8l4 4-4 4M20 12H9"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'up' => '<path d="M12 19V5M6 11l6-6 6 6"/>',
        'down' => '<path d="M12 5v14M6 13l6 6 6-6"/>',
        'copy' => '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>',
        'code' => '<path d="M8 8l-5 4 5 4M16 8l5 4-5 4M14 5l-4 14"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'check' => '<path d="M5 12l5 5 9-10"/>',
        'save' => '<path d="M5 3h11l3 3v15H5z"/><path d="M8 3v6h8V3M8 21v-7h8v7"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'download' => '<path d="M12 4v12M7 11l5 5 5-5M4 20h16"/>',
        'link' => '<path d="M10 14a4 4 0 005.7 0l3-3a4 4 0 00-5.7-5.7l-1 1M14 10a4 4 0 00-5.7 0l-3 3a4 4 0 005.7 5.7l1-1"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    ];
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . ($paths[$name] ?? '') . '</svg>';
}

function nav_items(): array
{
    $items = [
        ['dashboard', 'Panoramica', 'grid', []],
        ['pages', 'Pagine', 'pages', []],
        ['slides', 'Slide', 'slides', []],
        ['media', 'Fotografie', 'photo', []],
        'CONTENUTI',
        ['pages', 'Progetti', 'folder', ['g' => 'Progetti']],
        ['news', 'News ed eventi', 'news', []],
        ['translations', 'Traduzioni', 'globe', []],
        ['pages', 'Bilanci', 'euro', ['g' => 'Chi siamo', 'q' => 'bilancio']],
        ['changelog', 'Registro modifiche', 'history', []],
    ];
    if (is_admin()) {
        $items[] = 'SITO';
        $items[] = ['site', 'Menu, piè di pagina, sitemap', 'menu', []];
        $items[] = ['users', 'Utenti', 'users', []];
        $items[] = ['settings', 'Impostazioni', 'gear', []];
    }
    return $items;
}

function layout_start(string $title, string $active = 'dashboard', array $opt = []): void
{
    $u = current_user();
    $initials = '';
    foreach (preg_split('~\s+~', (string)$u['name']) ?: [] as $w) {
        $initials .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    $initials = mb_substr($initials, 0, 2);
    $cur = $opt['nav'] ?? $active;
    $curQ = $opt['navq'] ?? '';
    ?><!doctype html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> — Back office Watoto Kenya</title>
<link rel="icon" href="../favicon.png" type="image/png">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body class="app" data-page="<?= e($active) ?>">
<a class="skip-link" href="#content">Vai al contenuto</a>
<aside class="sidebar" id="sidebar">
  <a class="side-logo" href="<?= e(url()) ?>"><img src="../assets/img/logo-watoto-odv.webp" alt="Watoto Kenya ODV — Panoramica" width="150" height="116"></a>
  <nav aria-label="Navigazione back office">
    <?php foreach (nav_items() as $it): ?>
      <?php if (is_string($it)): ?>
        <div class="nav-label"><?= e($it) ?></div>
      <?php else:
        [$p, $label, $ic, $q] = $it;
        $isActive = ($cur === $p) && ((($q['g'] ?? '') . ($q['q'] ?? '')) === $curQ);
        if ($p === 'pages' && !$q && $curQ !== '') { $isActive = false; }
        ?>
        <a class="nav-link<?= $isActive ? ' is-active' : '' ?>" href="<?= e(url($p, $q)) ?>"<?= $isActive ? ' aria-current="page"' : '' ?>><?= icon($ic) ?><span><?= e($label) ?></span></a>
      <?php endif; ?>
    <?php endforeach; ?>
  </nav>
  <button class="collapse-btn" type="button" id="collapse-menu"><?= icon('left', 16) ?><span>Riduci menu</span></button>
</aside>
<div class="main-col">
  <header class="topbar">
    <div class="titles">
      <div class="crumbs"><span>Watoto Kenya ODV</span><span aria-hidden="true">/</span><span><?= e($opt['crumb'] ?? 'Back office') ?></span></div>
      <?php if (!empty($opt['h1'])): ?><h1><?= e($opt['h1']) ?></h1><?php endif; ?>
    </div>
    <div class="top-actions">
      <button class="menu-open" type="button" id="menu-open" aria-label="Apri menu"><?= icon('menu') ?></button>
      <a class="link-site" href="../" target="_blank" rel="noopener">Vedi sito <?= icon('arrow', 14) ?></a>
      <a class="btn btn-primary" href="<?= e(url('news', ['new' => 1])) ?>"><?= icon('plus', 16) ?> Nuova notizia</a>
      <details class="user-menu">
        <summary class="avatar" aria-label="Account di <?= e($u['name']) ?>"><?= e($initials) ?></summary>
        <div class="user-pop">
          <strong><?= e($u['name']) ?></strong>
          <span class="muted small"><?= e($u['email']) ?> · <?= $u['role'] === 'admin' ? 'Amministratore' : 'Redattore' ?></span>
          <a href="<?= e(url('profile')) ?>">Il mio profilo e password</a>
          <form method="post" action="logout.php"><?= csrf_field() ?><button type="submit" class="linklike"><?= icon('logout', 16) ?> Esci</button></form>
        </div>
      </details>
    </div>
  </header>
  <main id="content" class="content">
<?php
}

function layout_end(array $scripts = []): void
{
    ?>
  </main>
  <footer class="app-foot"><span>Back office v<?= e(APP_VERSION) ?></span><span aria-hidden="true">·</span><span>Le modifiche vengono salvate direttamente nei file del sito</span><span aria-hidden="true">·</span><span>PHP <?= e(PHP_VERSION) ?></span></footer>
</div>
<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
<script src="assets/admin.js"></script>
<?php foreach ($scripts as $s): ?><script src="assets/<?= e($s) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Miniatura di una pagina: og:image locale o prima immagine di testata. */
function page_thumb(array $m): string
{
    $img = preg_replace('~^' . preg_quote(base_url(), '~') . '/~', '', $m['og_image'] ?? '');
    return $img && preg_match('~^assets/~', $img) ? '../' . $img : '';
}
