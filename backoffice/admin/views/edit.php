<?php
declare(strict_types=1);
$rel = (string)($_GET['f'] ?? '');
if (!Site::validPath($rel) || !is_file(SITE_ROOT . '/' . $rel)) {
    http_response_code(404);
    layout_start('Pagina non trovata', 'pages', ['h1' => 'Pagina non trovata']);
    echo '<p>La pagina richiesta non esiste. <a href="' . e(url('pages')) . '">Torna all’elenco.</a></p>';
    layout_end();
    return;
}
$meta = Site::meta($rel, Site::read($rel));
layout_start('Modifica: ' . ($meta['h1'] ?: $rel), 'edit', ['nav' => 'pages', 'crumb' => 'Pagine / ' . $meta['group'], 'navq' => '']);
?>
<div class="editor" id="editor" data-path="<?= e($rel) ?>" data-lang="<?= e($meta['lang']) ?>" data-site="<?= e(site_url()) ?>">
  <div class="ed-bar">
    <div class="ed-id">
      <strong id="ed-title"><?= e($meta['h1'] ?: $rel) ?></strong>
      <span class="muted small mono"><?= e($rel) ?></span>
    </div>
    <div class="lang-switch" role="group" aria-label="Lingua">
      <?php
      $it = $meta['lang'] === 'it' ? $rel : $meta['pair'];
      $en = $meta['lang'] === 'en' ? $rel : $meta['pair'];
      ?>
      <a class="lang<?= $meta['lang'] === 'it' ? ' on' : '' ?>" data-nav href="<?= e($it ? url('edit', ['f' => $it]) : '#') ?>"<?= $it ? '' : ' aria-disabled="true"' ?>>IT</a>
      <a class="lang<?= $meta['lang'] === 'en' ? ' on' : '' ?>" data-nav href="<?= e($en ? url('edit', ['f' => $en]) : '#') ?>"<?= $en ? '' : ' aria-disabled="true"' ?>>EN</a>
    </div>
    <div class="ed-tools">
      <span class="dirty" id="ed-dirty" hidden>Modifiche non salvate</span>
      <button class="btn btn-sm" type="button" id="ed-undo" title="Annulla (Ctrl+Z)">Annulla</button>
      <button class="btn btn-sm" type="button" id="ed-redo" title="Ripeti (Ctrl+Y)">Ripeti</button>
      <button class="btn btn-sm" type="button" id="ed-compare" aria-pressed="false" <?= $meta['pair'] ? '' : 'disabled' ?>>Confronta traduzione</button>
      <button class="btn btn-sm" type="button" id="ed-preview" aria-pressed="false"><?= icon('eye', 15) ?> Anteprima</button>
      <a class="btn btn-sm" href="../<?= e($rel) ?>" target="_blank" rel="noopener">Pagina pubblica <?= icon('arrow', 13) ?></a>
      <button class="btn btn-primary btn-sm" type="button" id="ed-save"><?= icon('save', 15) ?> Salva</button>
    </div>
  </div>

  <div class="ed-body">
    <div class="ed-stage" id="ed-stage">
      <div class="frame-wrap"><iframe id="ed-frame" title="Pagina in modifica" sandbox="allow-same-origin"></iframe></div>
      <div class="frame-wrap ref" id="ed-ref-wrap" hidden><div class="ref-label" id="ed-ref-label">Traduzione</div><iframe id="ed-ref" title="Traduzione di riferimento" sandbox="allow-same-origin"></iframe></div>
      <div class="ed-loading" id="ed-loading">Caricamento della pagina…</div>
    </div>

    <aside class="ed-panel" aria-label="Strumenti di modifica">
      <div class="tabs" role="tablist">
        <button role="tab" id="tab-el" aria-selected="true" aria-controls="pn-el" class="tab on" type="button">Elemento</button>
        <button role="tab" id="tab-seo" aria-selected="false" aria-controls="pn-seo" class="tab" type="button">SEO</button>
        <button role="tab" id="tab-ver" aria-selected="false" aria-controls="pn-ver" class="tab" type="button">Versioni</button>
      </div>

      <div class="pane" id="pn-el" role="tabpanel" aria-labelledby="tab-el">
        <p class="hint" id="el-hint">Clicca un testo per scriverci direttamente. Clicca un’immagine, un link o un blocco per modificarlo.</p>
        <div id="el-info" hidden>
          <div class="crumbs-el" id="el-crumbs" aria-label="Percorso dell’elemento"></div>
          <div class="el-actions" id="el-actions">
            <button type="button" class="btn btn-sm" data-act="up" title="Sposta su"><?= icon('up', 15) ?></button>
            <button type="button" class="btn btn-sm" data-act="down" title="Sposta giù"><?= icon('down', 15) ?></button>
            <button type="button" class="btn btn-sm" data-act="dup" title="Duplica"><?= icon('copy', 15) ?></button>
            <button type="button" class="btn btn-sm" data-act="html" title="Modifica il codice HTML"><?= icon('code', 15) ?></button>
            <button type="button" class="btn btn-sm btn-danger" data-act="del" title="Elimina"><?= icon('trash', 15) ?></button>
          </div>
          <div id="el-img" hidden class="stack">
            <img id="el-img-prev" alt="" class="el-prev">
            <button type="button" class="btn btn-sm" id="el-img-pick">Cambia immagine</button>
            <label>Testo alternativo (per accessibilità e SEO) <input id="el-img-alt" maxlength="220"></label>
          </div>
          <div id="el-link" hidden class="stack">
            <label>Indirizzo del link <input id="el-link-href" placeholder="https://… oppure pagina.html"></label>
            <label class="check"><input type="checkbox" id="el-link-blank"> Apri in una nuova scheda</label>
            <label>Collega a una pagina del sito
              <select id="el-link-page"><option value="">— scegli —</option></select>
            </label>
          </div>
        </div>
        <div class="insert">
          <h3>Aggiungi</h3>
          <p class="hint small">Inserisce l’elemento dopo quello selezionato (o in fondo alla pagina).</p>
          <div class="ins-grid">
            <button type="button" class="btn btn-sm" data-ins="p">Paragrafo</button>
            <button type="button" class="btn btn-sm" data-ins="h2">Titolo</button>
            <button type="button" class="btn btn-sm" data-ins="h3">Sottotitolo</button>
            <button type="button" class="btn btn-sm" data-ins="ul">Elenco</button>
            <button type="button" class="btn btn-sm" data-ins="img">Immagine</button>
            <button type="button" class="btn btn-sm" data-ins="btn">Pulsante</button>
            <button type="button" class="btn btn-sm" data-ins="section">Sezione di testo</button>
          </div>
        </div>
        <p class="hint small" id="el-home" hidden>Le immagini a rotazione in alto si gestiscono in <a href="<?= e(url('slides')) ?>">Slide</a>.</p>
      </div>

      <div class="pane" id="pn-seo" role="tabpanel" aria-labelledby="tab-seo" hidden>
        <p class="hint">Quello che si vede su Google e quando la pagina viene condivisa.</p>
        <label>Titolo SEO <input id="seo-title" maxlength="120"><small class="count" id="seo-title-n"></small></label>
        <label>Descrizione <textarea id="seo-desc" rows="4" maxlength="320"></textarea><small class="count" id="seo-desc-n"></small></label>
        <div class="stack">
          <span class="lbl">Immagine per i social</span>
          <img id="seo-img-prev" alt="" class="el-prev" hidden>
          <button type="button" class="btn btn-sm" id="seo-img-pick">Scegli immagine</button>
          <input type="hidden" id="seo-img">
        </div>
        <div class="serp" aria-label="Anteprima su Google"><div class="serp-url" id="serp-url"></div><div class="serp-title" id="serp-title"></div><div class="serp-desc" id="serp-desc"></div></div>
      </div>

      <div class="pane" id="pn-ver" role="tabpanel" aria-labelledby="tab-ver" hidden>
        <p class="hint">Ogni salvataggio crea una versione. Puoi tornare indietro in qualsiasi momento.</p>
        <ul class="ver-list" id="ver-list"></ul>
      </div>
    </aside>
  </div>
</div>

<div class="floatbar" id="floatbar" hidden role="toolbar" aria-label="Formattazione testo">
  <button type="button" data-cmd="bold" aria-label="Grassetto"><b>B</b></button>
  <button type="button" data-cmd="italic" aria-label="Corsivo"><i>I</i></button>
  <button type="button" data-cmd="link" aria-label="Collegamento"><?= icon('link', 15) ?></button>
  <button type="button" data-cmd="unlink" aria-label="Rimuovi collegamento">⊘</button>
  <button type="button" data-cmd="clear" aria-label="Rimuovi formattazione">T<sub>x</sub></button>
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
<div class="modal" id="m-html" hidden role="dialog" aria-modal="true" aria-labelledby="m-html-t">
  <div class="modal-card wide">
    <header><h2 id="m-html-t">Codice HTML dell’elemento</h2><button type="button" class="x" data-close aria-label="Chiudi">×</button></header>
    <p class="hint">Per utenti esperti. Script e stili inline vengono rimossi in automatico.</p>
    <textarea id="html-area" class="code" rows="16" spellcheck="false"></textarea>
    <footer><button type="button" class="btn" data-close>Annulla</button><button type="button" class="btn btn-primary" id="html-apply">Applica</button></footer>
  </div>
</div>
<div class="modal" id="m-link" hidden role="dialog" aria-modal="true" aria-labelledby="m-link-t">
  <div class="modal-card">
    <header><h2 id="m-link-t">Collegamento</h2><button type="button" class="x" data-close aria-label="Chiudi">×</button></header>
    <label>Indirizzo <input id="link-url" placeholder="https://… oppure pagina.html"></label>
    <label>Oppure scegli una pagina del sito <select id="link-page"><option value="">— scegli —</option></select></label>
    <label class="check"><input type="checkbox" id="link-blank"> Apri in una nuova scheda</label>
    <footer><button type="button" class="btn" data-close>Annulla</button><button type="button" class="btn btn-primary" id="link-apply">Applica</button></footer>
  </div>
</div>
<?php layout_end(['editor.js']); ?>
