<?php
declare(strict_types=1);
$pages = Site::pages();
$g = (string)($_GET['g'] ?? '');
$q = mb_strtolower(trim((string)($_GET['q'] ?? '')));
$groups = ['Home', 'Chi siamo', 'Progetti', 'Collaborazioni', 'News ed eventi', 'Notizie', 'Contatti', 'Sostienici', 'Pagine legali', 'Sistema'];

$rows = [];
foreach ($pages as $rel => $m) {
    if ($m['lang'] !== 'it' && $m['pair']) {
        continue; // mostro una riga per coppia (partendo dall'italiano)
    }
    if ($g !== '' && $m['group'] !== $g && !($g === 'Progetti' && $m['group'] === 'Progetti')) {
        continue;
    }
    if ($q !== '' && !str_contains(mb_strtolower($m['h1'] . ' ' . $rel . ' ' . $m['title']), $q)) {
        continue;
    }
    $rows[] = $m;
}
$title = $g !== '' ? $g : 'Pagine';
layout_start($title, 'pages', ['h1' => $q === 'bilancio' ? 'Bilanci' : ($g !== '' ? $g : 'Pagine del sito'), 'crumb' => 'Pagine', 'nav' => 'pages', 'navq' => $g . $q]);
?>
<form class="filters" method="get">
  <input type="hidden" name="p" value="pages">
  <div class="chips-row" role="group" aria-label="Filtra per sezione">
    <a class="fchip<?= $g === '' ? ' on' : '' ?>" href="<?= e(url('pages')) ?>">Tutte</a>
    <?php foreach ($groups as $gr): ?><a class="fchip<?= $g === $gr ? ' on' : '' ?>" href="<?= e(url('pages', ['g' => $gr])) ?>"><?= e($gr) ?></a><?php endforeach; ?>
  </div>
  <?php if ($g !== ''): ?><input type="hidden" name="g" value="<?= e($g) ?>"><?php endif; ?>
  <label class="search"><span class="sr">Cerca</span><input type="search" name="q" value="<?= e((string)($_GET['q'] ?? '')) ?>" placeholder="Cerca per titolo o nome file…"></label>
</form>

<div class="card table-card">
  <table class="tbl">
    <thead><tr><th>Pagina</th><th>Sezione</th><th>Traduzione</th><th>Ultima modifica</th><th class="r">Modifica</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $m): $en = $m['pair'] ? $pages[$m['pair']] : null; ?>
      <tr>
        <td><a class="row-title" href="<?= e(url('edit', ['f' => $m['path']])) ?>"><?= e($m['h1'] ?: $m['title']) ?></a><span class="muted small mono"><?= e($m['path']) ?></span></td>
        <td><?= e($m['group']) ?></td>
        <td>
          <?php if ($en): ?>
            <span class="badge <?= ($m['needs_review'] || $en['needs_review']) ? 'badge-warn' : 'badge-ok' ?>"><?= ($m['needs_review'] || $en['needs_review']) ? 'Da rivedere' : 'IT + EN' ?></span>
          <?php elseif ($m['group'] === 'Sistema'): ?><span class="muted">—</span>
          <?php else: ?><span class="badge badge-err">Manca EN</span><?php endif; ?>
        </td>
        <td><?php $d = $m['last_edit_at'] ?? ($en['last_edit_at'] ?? null); echo $d ? e(fmt_dt($d)) . '<span class="muted small">' . e($m['last_edit_by'] ?? ($en['last_edit_by'] ?? '')) . '</span>' : '<span class="muted">—</span>'; ?></td>
        <td class="r nowrap">
          <a class="btn btn-sm" href="<?= e(url('edit', ['f' => $m['path']])) ?>">IT</a>
          <?php if ($en): ?><a class="btn btn-sm" href="<?= e(url('edit', ['f' => $en['path']])) ?>">EN</a><?php endif; ?>
          <a class="btn btn-sm btn-ghost" href="../<?= e($m['path']) ?>" target="_blank" rel="noopener" aria-label="Apri la pagina pubblica"><?= icon('eye', 15) ?></a>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="5" class="muted">Nessuna pagina trovata.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php if ($q === 'bilancio'): ?>
  <p class="muted">I PDF dei bilanci si caricano da <a href="<?= e(url('media', ['tab' => 'docs'])) ?>">Fotografie e documenti → Documenti</a>.</p>
<?php endif; ?>
<?php layout_end(); ?>
