<?php
declare(strict_types=1);
layout_start('Piè di pagina, sitemap, backup', 'site', ['h1' => 'Sito: piè di pagina, sitemap e backup', 'crumb' => 'Sito']);
$n = 0;
$bytes = 0;
$root = realpath(SITE_ROOT);
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
    $rel = str_replace('\\', '/', ltrim(substr($f->getPathname(), strlen($root)), '/\\'));
    if ($f->isFile() && !str_starts_with($rel, 'admin/')) {
        $n++;
        $bytes += $f->getSize();
    }
}
$lastBk = DB::one("SELECT created_at, user_name FROM {p}changelog WHERE action = 'backup' ORDER BY id DESC LIMIT 1");
?>
<section class="card form-card stack wide-card">
  <h2>Piè di pagina</h2>
  <p class="hint">È la parte in fondo a ogni pagina (contatti, link, note legali). Qui sotto lo vedi com’è davvero: <strong>clicca un testo per scriverci sopra</strong>, clicca un link per cambiarne l’indirizzo. Si applica a tutte le pagine della lingua scelta.</p>
  <div class="bar">
    <div class="lang-switch" role="group" aria-label="Lingua del piè di pagina"><button type="button" class="lang on" data-lang="it">Italiano</button><button type="button" class="lang" data-lang="en">English</button></div>
    <div class="lang-switch" role="group" aria-label="Modalità"><button type="button" class="lang on" data-mode="vis">Anteprima</button><button type="button" class="lang" data-mode="code">Codice HTML</button></div>
    <span class="spacer"></span><span class="dirty" id="ft-dirty" hidden>Modifiche non salvate</span>
  </div>
  <div class="ft-grid" id="ft-vis">
    <div class="ft-stage"><iframe id="ft-frame" title="Anteprima del piè di pagina" sandbox="allow-same-origin"></iframe></div>
    <div class="ft-side">
      <p class="hint" id="ft-hint">Nessun elemento selezionato.</p>
      <div id="ft-sel" hidden class="stack">
        <span class="lbl" id="ft-sel-name"></span>
        <div id="ft-link" hidden class="stack"><label>Indirizzo del link <input id="ft-href" placeholder="https://… oppure pagina.html"></label>
          <label class="check"><input type="checkbox" id="ft-blank"> Apri in una nuova scheda</label></div>
        <div class="el-actions">
          <button type="button" class="btn btn-sm" data-fa="up">↑ Su</button><button type="button" class="btn btn-sm" data-fa="down">↓ Giù</button>
          <button type="button" class="btn btn-sm" data-fa="dup">Duplica</button><button type="button" class="btn btn-sm btn-danger" data-fa="del">Elimina</button>
        </div>
      </div>
    </div>
  </div>
  <textarea id="ft-html" class="code" rows="16" spellcheck="false" aria-label="Codice HTML del piè di pagina" hidden></textarea>
  <p class="hint" id="ft-info"></p>
  <div class="bar"><button class="btn btn-primary" type="button" id="ft-save"><?= icon('save', 16) ?> Applica a tutte le pagine</button></div>
</section>

<section class="card form-card stack wide-card">
  <h2>Sitemap e motori di ricerca</h2>
  <p class="hint">La sitemap è l’elenco delle pagine che i motori di ricerca devono conoscere. Si aggiorna da sola a ogni modifica; qui puoi controllarla e ritoccarla. Puoi <strong>togliere una pagina</strong>, cambiare la <strong>priorità</strong> (1.0 = la più importante) e la <strong>data di ultima modifica</strong>. Le pagine e le traduzioni collegate (hreflang) restano sempre coerenti. Togliere una pagina dalla sitemap non la nasconde da Google: serve solo a non segnalarla.</p>
  <div class="bar">
    <div class="lang-switch" role="group" aria-label="Vista sitemap"><button type="button" class="lang on" data-sm="table">Elenco</button><button type="button" class="lang" data-sm="xml">XML</button></div>
    <input type="search" id="sm-q" class="search-in" placeholder="Cerca una pagina…">
    <span class="spacer"></span><span class="muted small" id="sm-count"></span>
  </div>
  <div id="sm-table-wrap" class="table-card"><table class="tbl" id="sm-table"><thead><tr><th>Nella sitemap</th><th>Pagina</th><th>Lingua</th><th>Priorità</th><th>Ultima modifica</th></tr></thead><tbody></tbody></table></div>
  <div id="sm-xml-wrap" hidden class="stack">
    <p class="hint">Puoi modificare l’XML a mano: viene controllato prima di salvare. Sono ammesse solo pagine esistenti del sito; quelle che togli dall’XML risulteranno escluse.</p>
    <textarea id="sm-xml" class="code" rows="18" spellcheck="false" aria-label="Contenuto di sitemap.xml"></textarea>
  </div>
  <div class="bar"><button class="btn btn-primary" type="button" id="sm-save"><?= icon('save', 16) ?> Salva sitemap</button>
    <button class="btn" type="button" id="sm-rebuild">Rigenera dalle pagine</button>
    <a class="btn btn-ghost" href="../sitemap.xml" target="_blank" rel="noopener">Apri sitemap.xml <?= icon('arrow', 14) ?></a>
    <a class="btn btn-ghost" href="../robots.txt" target="_blank" rel="noopener">Apri robots.txt <?= icon('arrow', 14) ?></a></div>
</section>

<section class="card form-card stack wide-card">
  <h2>Backup del sito</h2>
  <p>Il backup è una <strong>copia di sicurezza</strong> di tutto il sito (pagine, foto, documenti, sitemap) in un unico file ZIP che scarichi sul tuo computer. Il pannello <code>admin</code> e il database non sono inclusi: il database contiene solo utenti, registro e versioni.</p>
  <ul class="kv">
    <li><span>File che verrebbero salvati</span><strong><?= (int)$n ?> file · <?= e(human_size($bytes)) ?></strong></li>
    <li><span>Ultimo backup scaricato</span><strong><?= $lastBk ? e(fmt_dt($lastBk['created_at'])) . ' — ' . e((string)$lastBk['user_name']) : 'mai' ?></strong></li>
  </ul>
  <p class="hint"><strong>Quando farlo:</strong> prima di modifiche grandi e a fine di ogni sessione importante. <strong>Come ripristinare:</strong> decomprimi lo ZIP e ricarica i file nella cartella del sito dal pannello del tuo hosting (File Manager o FTP), sovrascrivendo quelli esistenti. Per tornare indietro su una singola pagina basta invece la scheda «Versioni» dell’editor.</p>
  <div class="bar"><a class="btn btn-primary" href="api.php?a=backup.download&amp;t=<?= e(rawurlencode(csrf_token())) ?>"><?= icon('download', 16) ?> Scarica il backup ora</a></div>
</section>
<?php layout_end(['site.js']); ?>
