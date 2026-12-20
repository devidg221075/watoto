# Back office Watoto Kenya — guida all'installazione e all'uso

## Cosa serve
- Hosting con **PHP 8.3** (estensioni: pdo_mysql, mbstring, dom, gd con WebP, zip, fileinfo) e un database **MySQL/MariaDB** vuoto (crealo dal pannello dell'hosting: ti servono nome database, utente, password).
- Il pacchetto `watoto-sito-con-backoffice.zip` contiene il sito e la cartella `admin/`.

## Installazione (5 minuti)
1. Carica **tutto il contenuto dello ZIP** nella cartella pubblica del sito (es. `public_html/`), compresi i file nascosti `.htaccess` e la cartella `admin/`.
2. Permessi di scrittura (755, oppure 775 se l'hosting lo richiede) per: `admin/storage/`, `assets/img/`, `assets/docs/` (creala se manca), la cartella principale e `en/` (il pannello riscrive le pagine HTML e `sitemap.xml`).
3. Apri `https://www.watotokenya.org/admin/` → parte la **procedura guidata**:
   - controllo dei requisiti del server;
   - **codice di installazione** (te lo ha consegnato chi ha preparato il pacchetto, formato `WK-XXXX-XXXX-XXXX`);
   - dati del database (host, porta, nome, utente, password, prefisso tabelle);
   - indirizzo pubblico del sito;
   - nome, email e password del primo amministratore.
4. Fine: il codice di installazione viene cancellato dal server e si entra con l'account creato.

## Cosa si può modificare
| Voce | Cosa fa |
|---|---|
| **Pagine** | Tutte le pagine IT/EN: si scrive direttamente nella pagina (editor visuale), si spostano/duplicano/eliminano blocchi, si cambiano foto e link, si aggiungono paragrafi, titoli, elenchi, immagini, pulsanti, sezioni. Scheda **SEO** (titolo, descrizione, immagine social, anteprima Google) e scheda **Versioni** (ogni salvataggio si può ripristinare). **Confronta traduzione** affianca IT/EN. |
| **Slide** | Foto a rotazione della home, ordine, testi alternativi IT/EN. |
| **Fotografie / Documenti** | Carica foto (ridimensionate e convertite in WebP), cerca, vedi dove sono usate, elimina quelle non usate; carica PDF (bilanci). |
| **News ed eventi** | Crea una notizia IT+EN in un colpo solo (pagina, scheda nell'elenco, sitemap), modifica titoli/data/foto, elimina. |
| **Traduzioni** | Mostra le coppie IT/EN e segnala quelle «da rivedere» dopo una modifica. |
| **Registro modifiche** | Chi ha fatto cosa e quando. |
| **Sito** | Piè di pagina condiviso, rigenerazione sitemap, **backup ZIP** del sito. |
| **Utenti / Impostazioni** | Più utenti (amministratori e redattori), password, indirizzo pubblico. |

## Come funziona (e cosa sapere)
- Il sito resta **statico** (veloce, sicuro): il pannello modifica direttamente i file HTML. Il database contiene solo utenti, registro e versioni precedenti.
- Ogni salvataggio aggiorna titolo, descrizione, dati strutturati e **sitemap.xml** in automatico.
- Il **menu in alto** delle pagine non è modificabile dal pannello (varia da pagina a pagina): si cambia a richiesta.
- La home: il testo si modifica in «Pagine → Home», le immagini a rotazione in «Slide».
- Non ci sono statistiche di visita (usa Google Search Console / Analytics).
- Sicurezza: sessione protetta, protezione CSRF, limite ai tentativi di accesso, password ≥ 10 caratteri con lettere e numeri, pannello non indicizzabile. Consigliato: HTTPS attivo e, se possibile, limitare `/admin/` per IP dal pannello dell'hosting.
- Fai un **backup** (voce Sito) prima di grandi modifiche e dopo ogni sessione importante.
- Le protezioni delle cartelle `admin/lib`, `views`, `storage` usano `.htaccess` (server Apache/LiteSpeed). Su Nginx vanno replicate nella configurazione.

## Aggiornare il pannello
Sostituisci i file in `admin/` (tranne `admin/storage/`, che contiene la configurazione).
