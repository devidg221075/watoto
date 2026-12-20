<?php
declare(strict_types=1);
$pages = Site::pages();
$onlyReview = !empty($_GET['review']);
layout_start('Traduzioni', 'translations', ['h1' => 'Traduzioni IT / EN', 'crumb' => 'Traduzioni']);
$rows = [];
foreach ($pages as $rel => $m) {
    if ($m['lang'] !== 'it' || $m['group'] === 'Sistema') {
        continue;
    }
    $en = $m['pair'] ? $pages[$m['pair']] : null;
    $review = $m['needs_review'] || ($en['needs_review'] ?? 0);
    if ($onlyReview && !$review) {
        continue;
    }
    $rows[] = [$m, $en, $review];
}
?>
<p class="lead">Confronta titoli e descrizioni delle due lingue. Quando salvi una pagina, la sua traduzione viene segnata «da rivedere» finché non la apri e la salvi.</p>
<div class="bar">
  <a class="fchip<?= $onlyReview ? '' : ' on' ?>" href="<?= e(url('translations')) ?>">Tutte</a>
  <a class="fchip<?= $onlyReview ? ' on' : '' ?>" href="<?= e(url('translations', ['review' => 1])) ?>">Solo da rivedere</a>
</div>
<div class="card table-card">
<table class="tbl">
  <thead><tr><th>Italiano</th><th>English</th><th>Stato</th><th class="r"></th></tr></thead>
  <tbody>
  <?php foreach ($rows as [$m, $en, $review]): ?>
    <tr>
      <td><a class="row-title" href="<?= e(url('edit', ['f' => $m['path']])) ?>"><?= e($m['h1']) ?></a><span class="muted small"><?= e(mb_strimwidth($m['description'], 0, 90, '…')) ?></span></td>
      <td><?php if ($en): ?><a class="row-title" href="<?= e(url('edit', ['f' => $en['path']])) ?>"><?= e($en['h1']) ?></a><span class="muted small"><?= e(mb_strimwidth($en['description'], 0, 90, '…')) ?></span><?php else: ?><span class="muted">—</span><?php endif; ?></td>
      <td><?php if (!$en): ?><span class="badge badge-err">Manca EN</span><?php elseif ($review): ?><span class="badge badge-warn">Da rivedere</span><?php else: ?><span class="badge badge-ok">Allineata</span><?php endif; ?></td>
      <td class="r nowrap"><a class="btn btn-sm" href="<?= e(url('edit', ['f' => $m['path']])) ?>">IT</a> <?php if ($en): ?><a class="btn btn-sm" href="<?= e(url('edit', ['f' => $en['path']])) ?>">EN</a><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" class="muted">Nessuna pagina da mostrare.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php layout_end(); ?>
