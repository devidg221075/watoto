<?php
declare(strict_types=1);
/** @var array $user */
$pages = Site::pages();
$news = News::all();
$slides = Slides::load();
$images = Media::listImages();
$home = $pages['index.html'];
$homeHtml = Site::read('index.html');
$heroH1 = preg_match('~<section class="hero">.*?<h1[^>]*>(.*?)</h1>~s', $homeHtml, $x) ? trim(strip_tags(preg_replace('~<br\s*/?>~i', ' ', $x[1]))) : $home['h1'];

// modifiche per giorno (ultimi 14)
$days = [];
for ($i = 13; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i day"))] = 0;
}
foreach (DB::all("SELECT DATE(created_at) d, COUNT(*) n FROM {p}changelog WHERE action <> 'login' AND created_at >= ? GROUP BY DATE(created_at)", [date('Y-m-d', strtotime('-13 day'))]) as $r) {
    if (isset($days[$r['d']])) {
        $days[$r['d']] = (int)$r['n'];
    }
}
$max = max(1, max($days));
$pts = [];
$k = 0;
foreach ($days as $n) {
    $pts[] = round($k * (300 / 13), 1) . ',' . round(70 - ($n / $max) * 60, 1);
    $k++;
}
$week = array_sum(array_slice($days, -7));
$recent = DB::all('SELECT * FROM {p}changelog WHERE action <> ? ORDER BY id DESC LIMIT 5', ['login']);

// bilinguismo per gruppo
$groups = [];
foreach ($pages as $rel => $m) {
    if ($m['lang'] !== 'it' || $m['group'] === 'Sistema') {
        continue;
    }
    $g = in_array($m['group'], ['Notizie', 'News ed eventi'], true) ? 'News ed eventi' : $m['group'];
    $groups[$g]['tot'] = ($groups[$g]['tot'] ?? 0) + 1;
    $ok = $m['pair'] && !$m['needs_review'] && empty($pages[$m['pair']]['needs_review']);
    $groups[$g]['ok'] = ($groups[$g]['ok'] ?? 0) + ($ok ? 1 : 0);
    $groups[$g]['pair'] = ($groups[$g]['pair'] ?? 0) + ($m['pair'] ? 1 : 0);
}
$projects = array_values(array_filter($pages, fn($m) => $m['lang'] === 'it' && $m['group'] === 'Progetti' && $m['path'] !== 'progetti.html'));
$first = explode(' ', trim($user['name']))[0];

layout_start('Panoramica', 'dashboard', ['h1' => 'Ciao, ' . $first . '.', 'crumb' => 'Panoramica']);
?>
<div class="dash-top">
  <section class="card hero-card" aria-label="Slide della home">
    <?php if ($slides): ?>
      <img id="dash-hero-img" src="../<?= e($slides[0]['path']) ?>" alt="<?= e($slides[0]['alt_it']) ?>" data-slides="<?= e(json_encode(array_map(fn($s) => ['src' => '../' . $s['path'], 'alt' => $s['alt_it']], $slides), JSON_UNESCAPED_SLASHES)) ?>">
    <?php endif; ?>
    <div class="hero-shade"></div>
    <div class="hero-body">
      <div class="hero-meta">HOMEPAGE <span>/</span> SLIDE <b id="dash-hero-n">1</b> DI <?= count($slides) ?></div>
      <h2><?= e($heroH1) ?></h2>
      <div class="hero-btns">
        <a class="pill" href="<?= e(url('slides')) ?>">Modifica slide <?= icon('arrow', 14) ?></a>
        <button class="pill round" type="button" id="dash-prev" aria-label="Slide precedente"><?= icon('left', 16) ?></button>
        <button class="pill round" type="button" id="dash-next" aria-label="Slide successiva"><?= icon('right', 16) ?></button>
        <button class="pill right" type="button" id="dash-pause">Pausa</button>
      </div>
    </div>
  </section>
  <section class="card stats-card" aria-label="Stato del sito">
    <header><h2>Stato del sito</h2><span class="chip-sel">Dati reali</span></header>
    <div class="kpis">
      <div><span>Pagine</span><strong><?= count(array_filter($pages, fn($m) => $m['group'] !== 'Sistema')) ?></strong></div>
      <div><span>Notizie</span><strong><?= count($news) ?></strong></div>
      <div><span>Fotografie</span><strong><?= count($images) ?></strong></div>
    </div>
    <svg class="spark" viewBox="0 0 300 80" preserveAspectRatio="none" role="img" aria-label="Modifiche negli ultimi 14 giorni">
      <polyline points="0,80 <?= e(implode(' ', $pts)) ?> 300,80" fill="rgba(245,166,35,.22)" stroke="none"/>
      <polyline points="<?= e(implode(' ', $pts)) ?>" fill="none" stroke="#c4421a" stroke-width="2" stroke-linejoin="round"/>
    </svg>
    <div class="spark-foot"><span>Modifiche giornaliere</span><span><?= $week ?> negli ultimi 7 giorni</span></div>
  </section>
</div>

<div class="tiles">
  <a class="tile t-yellow" href="<?= e(url('edit', ['f' => 'index.html'])) ?>"><?= icon('pages', 24) ?><span class="ta"><?= icon('arrow', 18) ?></span><strong>Modifica home</strong></a>
  <a class="tile t-rose" href="<?= e(url('slides')) ?>"><?= icon('slides', 24) ?><span class="ta"><?= icon('arrow', 18) ?></span><strong>Gestisci slide</strong></a>
  <a class="tile t-green" href="<?= e(url('media')) ?>"><?= icon('photo', 24) ?><span class="ta"><?= icon('arrow', 18) ?></span><strong>Carica foto</strong></a>
  <a class="tile t-blue" href="<?= e(url('pages', ['g' => 'Progetti'])) ?>"><?= icon('folder', 24) ?><span class="ta"><?= icon('arrow', 18) ?></span><strong>Aggiorna progetti</strong></a>
</div>

<div class="dash-grid">
  <section class="card">
    <header><h2>News ed eventi</h2><a class="more" href="<?= e(url('news')) ?>">Tutte <?= icon('arrow', 14) ?></a></header>
    <ul class="rows">
      <?php foreach (array_slice($news, 0, 3) as $n): ?>
        <li><div><a class="row-title" href="<?= e(url('edit', ['f' => $n['path']])) ?>"><?= e($n['title_it']) ?></a><span class="muted small"><?= e($n['date'] ? date('d/m/Y', strtotime($n['date'])) : '') ?> · Apri articolo</span></div>
          <span class="badge <?= $n['needs_review'] ? 'badge-warn' : 'badge-ok' ?>"><?= $n['needs_review'] ? 'EN da rivedere' : 'IT + EN' ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card">
    <header><h2>Slide della home</h2><a class="more" href="<?= e(url('slides')) ?>">Gestisci <?= icon('arrow', 14) ?></a></header>
    <p class="muted small">Trascina per riordinare o seleziona per modificare.</p>
    <ol class="thumbs">
      <?php foreach ($slides as $i => $s): ?>
        <li><a href="<?= e(url('slides')) ?>"><img src="../<?= e($s['path']) ?>" alt="<?= e($s['alt_it']) ?>" loading="lazy"><span><?= sprintf('%02d', $i + 1) ?></span></a></li>
      <?php endforeach; ?>
    </ol>
    <p class="muted small"><?= count($slides) ?> slide attive</p>
  </section>

  <section class="card">
    <header><h2>Progetti</h2><a class="more" href="<?= e(url('pages', ['g' => 'Progetti'])) ?>">Tutti <?= icon('arrow', 14) ?></a></header>
    <ul class="rows proj">
      <?php foreach (array_slice($projects, 0, 4) as $m): $t = page_thumb($m); ?>
        <li><?php if ($t): ?><img src="<?= e($t) ?>" alt="" loading="lazy"><?php else: ?><span class="ph"></span><?php endif; ?>
          <div><a class="row-title" href="<?= e(url('edit', ['f' => $m['path']])) ?>"><?= e($m['h1']) ?></a><span class="muted small"><?= e(mb_strimwidth($m['description'], 0, 52, '…')) ?></span></div>
          <span class="go"><?= icon('arrow', 16) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="card">
    <header><h2>Contenuti bilingui</h2><a class="more" href="<?= e(url('translations')) ?>">Traduzioni <?= icon('arrow', 14) ?></a></header>
    <ul class="rows biling">
      <?php foreach ($groups as $g => $c): ?>
        <li><span><?= e($g) ?></span><span class="badge <?= $c['ok'] === $c['tot'] ? 'badge-ok' : 'badge-warn' ?>"><?= $c['ok'] ?> / <?= $c['tot'] ?></span></li>
      <?php endforeach; ?>
    </ul>
    <p class="muted small">Pagine con traduzione presente e allineata.</p>
  </section>

  <section class="card">
    <header><h2>Fotografie</h2><a class="more" href="<?= e(url('media')) ?>">Apri archivio <?= icon('arrow', 14) ?></a></header>
    <div class="photo-strip">
      <?php foreach (array_slice($images, 0, 3) as $im): ?><img src="../<?= e($im['path']) ?>" alt="<?= e($im['name']) ?>" loading="lazy"><?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <header><h2>Ultime modifiche</h2><a class="more" href="<?= e(url('changelog')) ?>">Registro <?= icon('arrow', 14) ?></a></header>
    <ul class="rows">
      <?php foreach ($recent as $r): ?>
        <li><div><span class="row-title"><?= e($r['summary'] ?: action_label($r['action'])) ?></span><span class="muted small"><?= e($r['user_name']) ?> · <?= e(fmt_dt($r['created_at'])) ?></span></div></li>
      <?php endforeach; ?>
      <?php if (!$recent): ?><li><span class="muted">Nessuna modifica ancora.</span></li><?php endif; ?>
    </ul>
  </section>
</div>
<?php layout_end(['dashboard.js']); ?>
