<?php
declare(strict_types=1);
layout_start('News ed eventi', 'news', ['h1' => 'News ed eventi', 'crumb' => 'News ed eventi']);
?>
<div class="bar">
  <button class="btn btn-primary" type="button" id="n-new"><?= icon('plus', 16) ?> Nuova notizia</button>
  <span class="muted small" id="n-count"></span>
</div>
<div class="card table-card">
  <table class="tbl" id="n-table">
    <thead><tr><th>Immagine</th><th>Notizia</th><th>Data</th><th>Traduzione</th><th class="r">Azioni</th></tr></thead>
    <tbody></tbody>
  </table>
</div>

<div class="modal" id="m-news" hidden role="dialog" aria-modal="true" aria-labelledby="m-news-t">
  <div class="modal-card xl">
    <header><h2 id="m-news-t">Nuova notizia</h2><button type="button" class="x" data-close aria-label="Chiudi">×</button></header>
    <form id="f-news" class="stack" autocomplete="off">
      <div class="grid2">
        <label>Data <input type="date" id="f-date" required></label>
        <div class="stack"><span class="lbl">Immagine di copertina</span>
          <div class="pickrow"><img id="f-img-prev" alt="" class="el-prev small" hidden><button type="button" class="btn btn-sm" id="f-img-pick">Scegli immagine</button></div>
          <input type="hidden" id="f-img">
        </div>
      </div>
      <div class="cols2">
        <fieldset><legend>Italiano</legend>
          <label>Titolo <input id="f-title-it" required maxlength="160"></label>
          <label>Descrizione breve (Google e social) <textarea id="f-desc-it" rows="2" maxlength="300" required></textarea></label>
          <div class="rt" id="rt-it-wrap"><span class="lbl">Testo</span><div class="rt-bar"><button type="button" data-rt="bold"><b>B</b></button><button type="button" data-rt="italic"><i>I</i></button><button type="button" data-rt="insertUnorderedList">• Elenco</button><button type="button" data-rt="link">Link</button></div><div class="rt-area" id="f-body-it" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Testo in italiano"></div></div>
        </fieldset>
        <fieldset><legend>English</legend>
          <label>Title <input id="f-title-en" required maxlength="160"></label>
          <label>Short description (Google &amp; social) <textarea id="f-desc-en" rows="2" maxlength="300" required></textarea></label>
          <div class="rt" id="rt-en-wrap"><span class="lbl">Text</span><div class="rt-bar"><button type="button" data-rt="bold"><b>B</b></button><button type="button" data-rt="italic"><i>I</i></button><button type="button" data-rt="insertUnorderedList">• List</button><button type="button" data-rt="link">Link</button></div><div class="rt-area" id="f-body-en" contenteditable="true" role="textbox" aria-multiline="true" aria-label="Text in English"></div></div>
        </fieldset>
      </div>
      <p class="hint" id="f-hint">Verranno create due pagine collegate (italiano e inglese), aggiunte all’elenco news e alla sitemap. Dopo la creazione puoi rifinire il testo con l’editor visuale.</p>
      <footer><button type="button" class="btn" data-close>Annulla</button><button type="submit" class="btn btn-primary" id="f-submit">Crea notizia</button></footer>
    </form>
  </div>
</div>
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
<?php layout_end(['picker.js', 'news.js']); ?>
