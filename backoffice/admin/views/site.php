<?php
declare(strict_types=1);
layout_start('Piè di pagina, sitemap, backup', 'site', ['h1' => 'Sito: piè di pagina, sitemap e backup', 'crumb' => 'Sito']);
?>
<section class="card form-card stack">
  <h2>Piè di pagina (condiviso da tutte le pagine)</h2>
  <p class="hint">Indirizzo, contatti, link legali e social. La modifica si applica a tutte le pagine della lingua scelta. Il menu in alto non si modifica da qui: chiedimi la prossima versione.</p>
  <div class="lang-switch" role="group" aria-label="Lingua del piè di pagina"><button type="button" class="lang on" data-lang="it">IT</button><button type="button" class="lang" data-lang="en">EN</button></div>
  <textarea id="ft-html" class="code" rows="16" spellcheck="false" aria-label="Codice HTML del piè di pagina"></textarea>
  <p class="hint" id="ft-info"></p>
  <div class="bar"><button class="btn btn-primary" type="button" id="ft-save"><?= icon('save', 16) ?> Applica a tutte le pagine</button></div>
</section>

<section class="card form-card stack">
  <h2>Sitemap e motori di ricerca</h2>
  <p>La sitemap (<code>sitemap.xml</code>) si aggiorna da sola a ogni modifica, creazione o eliminazione. Puoi rigenerarla manualmente e controllarla.</p>
  <div class="bar"><button class="btn" type="button" id="sm-rebuild">Rigenera la sitemap</button>
    <a class="btn btn-ghost" href="../sitemap.xml" target="_blank" rel="noopener">Apri sitemap.xml <?= icon('arrow', 14) ?></a>
    <a class="btn btn-ghost" href="../robots.txt" target="_blank" rel="noopener">Apri robots.txt <?= icon('arrow', 14) ?></a></div>
</section>

<section class="card form-card stack">
  <h2>Backup del sito</h2>
  <p>Scarica uno ZIP con tutte le pagine, le foto e i documenti del sito (il pannello <code>admin</code> è escluso). Il database contiene solo utenti, registro modifiche e versioni.</p>
  <div class="bar"><a class="btn btn-primary" href="api.php?a=backup.download&amp;t=<?= e(rawurlencode(csrf_token())) ?>"><?= icon('download', 16) ?> Scarica il backup</a></div>
</section>
<?php layout_end(['site.js']); ?>
