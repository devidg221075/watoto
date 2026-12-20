<?php
declare(strict_types=1);
$per = 40;
$pg = max(1, (int)($_GET['n'] ?? 1));
$f = (string)($_GET['a'] ?? '');
$where = "action <> 'login'";
$args = [];
if ($f === 'login') {
    $where = "action = 'login'";
} elseif ($f !== '') {
    $where = 'action = ?';
    $args[] = $f;
}
$total = (int)DB::val("SELECT COUNT(*) FROM {p}changelog WHERE $where", $args);
$rows = DB::all("SELECT * FROM {p}changelog WHERE $where ORDER BY id DESC LIMIT $per OFFSET " . (($pg - 1) * $per), $args);
$pages = max(1, (int)ceil($total / $per));
layout_start('Registro modifiche', 'changelog', ['h1' => 'Registro modifiche', 'crumb' => 'Registro']);
?>
<p class="lead">Chi ha cambiato cosa e quando. Per le pagine puoi vedere e ripristinare le versioni dal pannello «Versioni» dell’editor.</p>
<div class="bar">
  <a class="fchip<?= $f === '' ? ' on' : '' ?>" href="<?= e(url('changelog')) ?>">Contenuti</a>
  <?php foreach (['page.save' => 'Pagine', 'news.create' => 'Notizie create', 'media.upload' => 'Foto', 'slides.save' => 'Slide', 'user.update' => 'Utenti', 'login' => 'Accessi'] as $k => $l): ?>
    <a class="fchip<?= $f === $k ? ' on' : '' ?>" href="<?= e(url('changelog', ['a' => $k])) ?>"><?= e($l) ?></a>
  <?php endforeach; ?>
</div>
<div class="card table-card">
<table class="tbl">
  <thead><tr><th>Quando</th><th>Chi</th><th>Azione</th><th>Dettaglio</th><th class="r"></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="nowrap"><?= e(fmt_dt($r['created_at'])) ?></td>
      <td><?= e($r['user_name']) ?></td>
      <td><span class="badge"><?= e(action_label($r['action'])) ?></span></td>
      <td><?= e($r['summary']) ?><?php if ($r['target'] && preg_match('~\.html$~', $r['target'])): ?> <span class="muted small mono"><?= e($r['target']) ?></span><?php endif; ?></td>
      <td class="r"><?php if ($r['target'] && preg_match('~\.html$~', $r['target']) && is_file(SITE_ROOT . '/' . $r['target'])): ?><a class="btn btn-sm" href="<?= e(url('edit', ['f' => $r['target']])) ?>">Apri</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">Nessuna voce.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pagine del registro">
  <?php if ($pg > 1): ?><a class="btn btn-sm" href="<?= e(url('changelog', ['a' => $f, 'n' => $pg - 1])) ?>">← Più recenti</a><?php endif; ?>
  <span class="muted small">Pagina <?= $pg ?> di <?= $pages ?></span>
  <?php if ($pg < $pages): ?><a class="btn btn-sm" href="<?= e(url('changelog', ['a' => $f, 'n' => $pg + 1])) ?>">Meno recenti →</a><?php endif; ?>
</nav>
<?php endif; ?>
<?php layout_end(); ?>
