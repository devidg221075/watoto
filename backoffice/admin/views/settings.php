<?php
declare(strict_types=1);
layout_start('Impostazioni', 'settings', ['h1' => 'Impostazioni', 'crumb' => 'Impostazioni']);
$du = @disk_free_space(SITE_ROOT);
?>
<form class="card form-card stack" id="f-settings">
  <h2>Indirizzo pubblico del sito</h2>
  <label>URL del sito <input id="st-url" value="<?= e(base_url()) ?>" required></label>
  <p class="hint">Usato per sitemap, indirizzi canonici e anteprime social delle nuove pagine. Le pagine già esistenti contengono già <code>https://www.watotokenya.org</code>: se cambi dominio va sostituito anche lì (chiedimi lo script).</p>
  <button class="btn btn-primary" type="submit">Salva</button>
</form>

<section class="card form-card stack">
  <h2>Sicurezza e sistema</h2>
  <ul class="kv">
    <li><span>Versione back office</span><strong><?= e(APP_VERSION) ?></strong></li>
    <li><span>PHP</span><strong><?= e(PHP_VERSION) ?></strong></li>
    <li><span>Database</span><strong>MySQL/MariaDB <?= e((string)DB::pdo()->getAttribute(PDO::ATTR_SERVER_VERSION)) ?></strong></li>
    <li><span>Limite caricamento file</span><strong><?= e((string)ini_get('upload_max_filesize')) ?> (post: <?= e((string)ini_get('post_max_size')) ?>)</strong></li>
    <li><span>Spazio libero</span><strong><?= $du ? e(human_size((int)$du)) : 'n/d' ?></strong></li>
    <li><span>Connessione protetta (HTTPS)</span><strong><?= is_https() ? 'Sì' : 'No — attivala sul tuo hosting' ?></strong></li>
  </ul>
  <p class="hint">Dopo l’installazione, per maggiore sicurezza puoi limitare l’accesso a <code>/admin/</code> per indirizzo IP dal tuo pannello di hosting.</p>
</section>
<?php layout_end(['settings.js']); ?>
