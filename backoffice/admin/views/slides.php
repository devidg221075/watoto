<?php
declare(strict_types=1);
layout_start('Slide della home', 'slides', ['h1' => 'Slide della home', 'crumb' => 'Slide']);
?>
<p class="lead">Le immagini che ruotano in alto nella home, in italiano e in inglese. Il testo sopra le immagini si modifica nella <a href="<?= e(url('edit', ['f' => 'index.html'])) ?>">pagina Home</a>.</p>
<div class="bar">
  <button class="btn" type="button" id="sl-add"><?= icon('plus', 16) ?> Aggiungi slide</button>
  <span class="muted small" id="sl-count"></span>
  <span class="spacer"></span>
  <span class="dirty" id="sl-dirty" hidden>Modifiche non salvate</span>
  <button class="btn btn-primary" type="button" id="sl-save"><?= icon('save', 16) ?> Salva le slide</button>
</div>
<ol class="slide-list" id="sl-list" aria-label="Elenco slide"></ol>

<div class="modal" id="m-picker" hidden role="dialog" aria-modal="true" aria-labelledby="m-picker-t">
  <div class="modal-card wide">
    <header><h2 id="m-picker-t">Scegli un’immagine</h2><button type="button" class="x" data-close aria-label="Chiudi">×</button></header>
    <div class="picker-tools">
      <input type="search" id="picker-q" placeholder="Cerca per nome…">
      <label class="btn btn-sm">Carica nuova foto<input type="file" id="picker-up" accept="image/jpeg,image/png,image/webp,image/gif" hidden></label>
    </div>
    <div class="picker-grid" id="picker-grid"></div>
  </div>
</div>
<?php layout_end(['picker.js', 'slides.js']); ?>
