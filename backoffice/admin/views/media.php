<?php
declare(strict_types=1);
$tab = ($_GET['tab'] ?? 'img') === 'docs' ? 'docs' : 'img';
layout_start('Fotografie e documenti', 'media', ['h1' => 'Fotografie e documenti', 'crumb' => 'Fotografie']);
?>
<div class="tabs-top" role="tablist">
  <a class="tabx<?= $tab === 'img' ? ' on' : '' ?>" href="<?= e(url('media')) ?>">Fotografie</a>
  <a class="tabx<?= $tab === 'docs' ? ' on' : '' ?>" href="<?= e(url('media', ['tab' => 'docs'])) ?>">Documenti (PDF)</a>
</div>

<?php if ($tab === 'img'): ?>
<div class="dropzone" id="dz" tabindex="0">
  <?= icon('upload', 28) ?>
  <strong>Trascina qui le foto oppure <label class="linklike">scegli dal computer<input type="file" id="m-file" accept="image/jpeg,image/png,image/webp,image/gif" multiple hidden></label></strong>
  <span class="muted small">JPG, PNG, WebP o GIF fino a 20 MB. Le foto vengono ridimensionate (max 1800 px) e convertite in WebP per un sito più veloce.</span>
  <div class="progress" id="dz-progress" hidden></div>
</div>
<div class="bar"><input type="search" id="m-q" class="search-in" placeholder="Cerca una foto per nome…"><span class="muted small" id="m-count"></span>
  <label class="check"><input type="checkbox" id="m-unused"> Solo foto non usate</label></div>
<div class="media-grid" id="m-grid" aria-live="polite"></div>
<?php else: ?>
<div class="dropzone" id="dz" tabindex="0">
  <?= icon('upload', 28) ?>
  <strong>Carica un PDF (bilanci, rendiconti, documenti) <label class="linklike">scegli dal computer<input type="file" id="d-file" accept="application/pdf" hidden></label></strong>
  <span class="muted small">PDF fino a 25 MB. Dopo il caricamento, collegalo da una pagina usando l’indirizzo mostrato qui sotto.</span>
</div>
<div class="card table-card"><table class="tbl" id="d-table"><thead><tr><th>Documento</th><th>Indirizzo da usare nei link</th><th>Dimensione</th><th>Caricato</th><th>Usato in</th><th class="r"></th></tr></thead><tbody></tbody></table></div>
<?php endif; ?>
<?php layout_end([$tab === 'img' ? 'media.js' : 'docs.js']); ?>
