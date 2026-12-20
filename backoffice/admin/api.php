<?php
declare(strict_types=1);
require __DIR__ . '/lib/core.php';
require __DIR__ . '/lib/site.php';
require __DIR__ . '/lib/media.php';
require __DIR__ . '/lib/content.php';

send_security_headers();
if (!is_installed()) {
    json_out(['ok' => false, 'error' => 'Pannello non installato.'], 503);
}
$user = current_user();
if (!$user) {
    json_out(['ok' => false, 'error' => 'Sessione scaduta: accedi di nuovo.', 'login' => true], 401);
}

$action = (string)($_GET['a'] ?? '');

// Download del backup (GET): protetto dal token in query
if ($action === 'backup.download') {
    if (!csrf_check($_GET['t'] ?? null)) {
        json_out(['ok' => false, 'error' => 'Token non valido.'], 403);
    }
    if (!class_exists('ZipArchive')) {
        json_out(['ok' => false, 'error' => 'Estensione zip non disponibile sul server.'], 500);
    }
    $tmp = tempnam(sys_get_temp_dir(), 'wkbk');
    $zip = new ZipArchive();
    $zip->open($tmp, ZipArchive::OVERWRITE);
    $root = realpath(SITE_ROOT);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $p = $f->getPathname();
        $rel = ltrim(substr($p, strlen($root)), '/\\');
        if ($f->isDir() || str_starts_with($rel, 'admin/') || str_starts_with($rel, 'admin\\')) {
            continue;
        }
        $zip->addFile($p, str_replace('\\', '/', $rel));
    }
    $zip->close();
    log_change('backup', '', '', 'Backup del sito scaricato');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="watoto-sito-backup-' . date('Y-m-d-His') . '.zip"');
    header('Content-Length: ' . filesize($tmp));
    readfile($tmp);
    @unlink($tmp);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(['ok' => false, 'error' => 'Metodo non consentito.'], 405);
}
if (!csrf_check($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
    json_out(['ok' => false, 'error' => 'Token di sicurezza non valido: ricarica la pagina.'], 403);
}

$ct = $_SERVER['CONTENT_TYPE'] ?? '';
$in = str_contains($ct, 'application/json') ? (json_decode((string)file_get_contents('php://input'), true) ?: []) : $_POST;

function need_admin(): void
{
    if (!is_admin()) {
        json_out(['ok' => false, 'error' => 'Operazione riservata agli amministratori.'], 403);
    }
}

try {
    switch ($action) {
        /* ------------------------------------------------------------ pagine */
        case 'page.load': {
            $rel = (string)($in['path'] ?? '');
            $html = Site::read($rel);
            $p = Site::parts($html);
            $meta = Site::meta($rel, $html);
            $pair = $meta['pair'] ? Site::meta($meta['pair'], Site::read($meta['pair'])) : null;
            json_out([
                'ok' => true, 'meta' => $meta, 'pair' => $pair ? ['path' => $pair['path'], 'lang' => $pair['lang'], 'title' => $pair['h1']] : null,
                'main' => $p['main'], 'header' => $p['header'], 'footer' => $p['footer'], 'main_open' => $p['main_open'],
                'styles' => Site::stylesheets($p['head']), 'dir' => str_contains($rel, '/') ? dirname($rel) . '/' : '',
                'is_home' => in_array($rel, ['index.html', 'en/index.html'], true),
                'revisions' => Site::revisions($rel, 15),
                'state' => DB::one('SELECT needs_review, last_edit_at, last_edit_by FROM {p}page_state WHERE path = ?', [$rel]),
            ]);
        }
        case 'page.save': {
            $rel = (string)($in['path'] ?? '');
            $res = Site::save($rel, [
                'main' => $in['main'] ?? null, 'title' => $in['title'] ?? null,
                'description' => $in['description'] ?? null, 'og_image' => $in['og_image'] ?? null, 'note' => $in['note'] ?? null,
            ]);
            if ($res['changed']) {
                $m = Site::meta($rel, Site::read($rel));
                log_change('page.save', $rel, $m['lang'], 'Modificata la pagina «' . ($m['h1'] ?: $rel) . '»', $res['revision']);
            }
            json_out(['ok' => true, 'changed' => $res['changed'], 'revisions' => Site::revisions($rel, 15)]);
        }
        case 'pages.list': {
            $o = [];
            foreach (Site::pages() as $rel => $m) {
                if ($m['group'] === 'Sistema') { continue; }
                $o[] = ['path' => $rel, 'lang' => $m['lang'], 'title' => $m['h1'] ?: $rel, 'group' => $m['group']];
            }
            json_out(['ok' => true, 'pages' => $o]);
        }
        case 'page.restore': {
            $rel = (string)($in['path'] ?? '');
            $rev = (int)($in['revision'] ?? 0);
            Site::restore($rel, $rev);
            $m = Site::meta($rel, Site::read($rel));
            log_change('page.restore', $rel, $m['lang'], 'Ripristinata una versione precedente di «' . ($m['h1'] ?: $rel) . '»', $rev);
            json_out(['ok' => true]);
        }
        case 'page.versionHtml': {
            $r = DB::one('SELECT content, path FROM {p}revisions WHERE id = ?', [(int)($in['revision'] ?? 0)]);
            if (!$r) {
                throw new RuntimeException('Versione non trovata.');
            }
            $html = (string)gzuncompress($r['content']);
            $p = Site::parts($html);
            json_out(['ok' => true, 'path' => $r['path'], 'main' => $p['main'], 'header' => $p['header'], 'footer' => $p['footer'], 'styles' => Site::stylesheets($p['head'])]);
        }

        /* ------------------------------------------------------------- slide */
        case 'slides.load':
            json_out(['ok' => true, 'slides' => Slides::load()]);
        case 'slides.save': {
            Slides::save((array)($in['slides'] ?? []));
            log_change('slides.save', 'index.html', '', 'Aggiornate le slide della home (' . count((array)$in['slides']) . ' immagini)');
            json_out(['ok' => true]);
        }

        /* ------------------------------------------------------------- media */
        case 'media.list':
            json_out(['ok' => true, 'images' => Media::listImages(), 'docs' => Media::listDocs()]);
        case 'media.upload': {
            if (empty($_FILES['file'])) {
                throw new RuntimeException('Nessun file ricevuto (controlla upload_max_filesize e post_max_size del server).');
            }
            $r = Media::uploadImage($_FILES['file']);
            log_change('media.upload', $r['path'], '', 'Caricata la foto ' . $r['name'] . ' (' . $r['w'] . '×' . $r['h'] . ')');
            json_out(['ok' => true, 'file' => $r]);
        }
        case 'doc.upload': {
            if (empty($_FILES['file'])) {
                throw new RuntimeException('Nessun file ricevuto.');
            }
            $r = Media::uploadDoc($_FILES['file']);
            log_change('doc.upload', $r['path'], '', 'Caricato il documento ' . $r['name']);
            json_out(['ok' => true, 'file' => $r]);
        }
        case 'media.delete': {
            $kind = ($in['kind'] ?? 'img') === 'doc' ? 'doc' : 'img';
            Media::delete((string)($in['name'] ?? ''), $kind);
            log_change($kind === 'doc' ? 'doc.delete' : 'media.delete', (string)$in['name'], '', 'Eliminato il file ' . $in['name']);
            json_out(['ok' => true]);
        }

        /* ------------------------------------------------------------ notizie */
        case 'news.list':
            json_out(['ok' => true, 'news' => News::all()]);
        case 'news.get': {
            $rel = (string)($in['path'] ?? '');
            $m = Site::pages()[$rel] ?? null;
            if (!$m || !$m['pair']) {
                throw new RuntimeException('Notizia non trovata.');
            }
            $en = Site::pages()[$m['pair']];
            $html = Site::read($rel);
            $img = preg_match('~<img class="article-image" src="([^"]*)"~', $html, $x) ? preg_replace('~^(\.\./)+~', '', $x[1]) : '';
            json_out(['ok' => true, 'news' => [
                'path' => $rel, 'pair' => $m['pair'], 'date' => $m['news_date'], 'image' => $img,
                'title_it' => $m['h1'], 'title_en' => $en['h1'], 'desc_it' => $m['description'], 'desc_en' => $en['description'],
            ]]);
        }
        case 'news.create': {
            $r = News::create($in);
            log_change('news.create', $r['it'], 'it', 'Creata la notizia «' . $in['title_it'] . '» (IT + EN)');
            json_out(['ok' => true, 'paths' => $r]);
        }
        case 'news.update': {
            News::update((string)($in['path'] ?? ''), $in);
            log_change('news.update', (string)$in['path'], '', 'Modificata la notizia «' . ($in['title_it'] ?? '') . '»');
            json_out(['ok' => true]);
        }
        case 'news.delete': {
            $rel = (string)($in['path'] ?? '');
            $t = Site::pages()[$rel]['h1'] ?? $rel;
            News::delete($rel);
            log_change('news.delete', $rel, '', 'Eliminata la notizia «' . $t . '» (IT + EN)');
            json_out(['ok' => true]);
        }

        /* ------------------------------------------------- piè di pagina / sitemap */
        case 'footer.load': {
            $lang = ($in['lang'] ?? 'it') === 'en' ? 'en' : 'it';
            $f = Footer::load($lang);
            $first = $f['pages'][0] ?? '';
            $st = [];
            $dir = '';
            if ($first !== '') {
                $st = Site::stylesheets(Site::parts(Site::read($first))['head']);
                $dir = str_contains($first, '/') ? dirname($first) . '/' : '';
            }
            json_out(['ok' => true] + $f + ['styles' => $st, 'dir' => $dir]);
        }
        case 'footer.save': {
            $lang = ($in['lang'] ?? 'it') === 'en' ? 'en' : 'it';
            $r = Footer::save($lang, (string)($in['html'] ?? ''));
            log_change('footer.save', '', $lang, 'Piè di pagina aggiornato su ' . $r['updated'] . ' pagine (' . strtoupper($lang) . ')');
            json_out(['ok' => true] + $r);
        }
        case 'sitemap.load': {
            $f = SITE_ROOT . '/sitemap.xml';
            json_out(['ok' => true, 'rows' => Sitemap::rows(), 'xml' => is_file($f) ? (string)file_get_contents($f) : '', 'base' => base_url()]);
        }
        case 'sitemap.save': {
            $rows = (array)($in['rows'] ?? []);
            $res = Sitemap::applyRows($rows);
            log_change('sitemap.save', 'sitemap.xml', '', 'Sitemap modificata (' . $res['count'] . ' indirizzi, ' . $res['excluded'] . ' esclusi)');
            json_out(['ok' => true] + $res + ['xml' => (string)file_get_contents(SITE_ROOT . '/sitemap.xml')]);
        }
        case 'sitemap.saveXml': {
            $rows = Sitemap::rowsFromXml((string)($in['xml'] ?? ''));
            $res = Sitemap::applyRows($rows);
            log_change('sitemap.save', 'sitemap.xml', '', 'Sitemap modificata come XML (' . $res['count'] . ' indirizzi)');
            json_out(['ok' => true] + $res + ['rows' => Sitemap::rows(), 'xml' => (string)file_get_contents(SITE_ROOT . '/sitemap.xml')]);
        }
        case 'sitemap.rebuild': {
            $n = Sitemap::rebuild();
            log_change('sitemap.rebuild', 'sitemap.xml', '', 'Sitemap rigenerata (' . $n . ' indirizzi)');
            json_out(['ok' => true, 'count' => $n]);
        }

        /* ------------------------------------------------------------- utenti */
        case 'users.list': {
            need_admin();
            json_out(['ok' => true, 'users' => DB::all('SELECT id, email, name, role, active, created_at, last_login_at FROM {p}users ORDER BY id')]);
        }
        case 'users.save': {
            need_admin();
            $id = (int)($in['id'] ?? 0);
            $email = mb_strtolower(trim((string)($in['email'] ?? '')));
            $name = trim((string)($in['name'] ?? ''));
            $role = ($in['role'] ?? '') === 'admin' ? 'admin' : 'editor';
            $active = !empty($in['active']) ? 1 : 0;
            $pass = (string)($in['password'] ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '') {
                throw new RuntimeException('Nome ed email validi sono obbligatori.');
            }
            if ($id === 0) {
                if ($err = check_password_strength($pass)) {
                    throw new RuntimeException($err);
                }
                if (DB::one('SELECT id FROM {p}users WHERE email = ?', [$email])) {
                    throw new RuntimeException('Esiste già un utente con questa email.');
                }
                DB::insert('users', ['email' => $email, 'name' => $name, 'role' => $role, 'pass_hash' => password_hash($pass, PASSWORD_DEFAULT), 'active' => $active, 'created_at' => now()]);
                log_change('user.create', $email, '', 'Creato l’utente ' . $name . ' (' . $role . ')');
            } else {
                if ($id === (int)$user['id'] && (!$active || $role !== 'admin')) {
                    throw new RuntimeException('Non puoi disattivare o declassare il tuo stesso account.');
                }
                if (DB::one('SELECT id FROM {p}users WHERE email = ? AND id <> ?', [$email, $id])) {
                    throw new RuntimeException('Esiste già un altro utente con questa email.');
                }
                DB::q('UPDATE {p}users SET email = ?, name = ?, role = ?, active = ? WHERE id = ?', [$email, $name, $role, $active, $id]);
                if ($pass !== '') {
                    if ($err = check_password_strength($pass)) {
                        throw new RuntimeException($err);
                    }
                    DB::q('UPDATE {p}users SET pass_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $id]);
                }
                log_change('user.update', $email, '', 'Modificato l’utente ' . $name . ($pass !== '' ? ' (password reimpostata)' : ''));
            }
            json_out(['ok' => true]);
        }
        case 'users.delete': {
            need_admin();
            $id = (int)($in['id'] ?? 0);
            if ($id === (int)$user['id']) {
                throw new RuntimeException('Non puoi eliminare il tuo stesso account.');
            }
            $u = DB::one('SELECT name, email FROM {p}users WHERE id = ?', [$id]);
            if (!$u) {
                throw new RuntimeException('Utente non trovato.');
            }
            DB::q('DELETE FROM {p}users WHERE id = ?', [$id]);
            log_change('user.delete', $u['email'], '', 'Eliminato l’utente ' . $u['name']);
            json_out(['ok' => true]);
        }
        case 'profile.save': {
            $name = trim((string)($in['name'] ?? ''));
            $cur = (string)($in['current'] ?? '');
            $new = (string)($in['password'] ?? '');
            if ($name === '') {
                throw new RuntimeException('Il nome è obbligatorio.');
            }
            DB::q('UPDATE {p}users SET name = ? WHERE id = ?', [$name, $user['id']]);
            if ($new !== '') {
                $row = DB::one('SELECT pass_hash FROM {p}users WHERE id = ?', [$user['id']]);
                if (!$row || !password_verify($cur, $row['pass_hash'])) {
                    throw new RuntimeException('La password attuale non è corretta.');
                }
                if ($err = check_password_strength($new)) {
                    throw new RuntimeException($err);
                }
                DB::q('UPDATE {p}users SET pass_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            }
            log_change('user.update', $user['email'], '', 'Aggiornato il proprio profilo');
            json_out(['ok' => true]);
        }

        /* --------------------------------------------------------- impostazioni */
        case 'settings.save': {
            need_admin();
            $b = rtrim(trim((string)($in['base_url'] ?? '')), '/');
            if (!preg_match('~^https?://[a-z0-9.-]+(:\d+)?(/[A-Za-z0-9._\~/-]*)?$~i', $b)) {
                throw new RuntimeException('Indirizzo del sito non valido (es. https://www.watotokenya.org).');
            }
            set_setting('base_url', $b);
            log_change('settings.save', 'base_url', '', 'Indirizzo pubblico del sito: ' . $b);
            json_out(['ok' => true]);
        }

        default:
            json_out(['ok' => false, 'error' => 'Azione sconosciuta.'], 404);
    }
} catch (Throwable $ex) {
    $code = ($ex instanceof RuntimeException || $ex instanceof InvalidArgumentException) ? 422 : 500;
    if ($code === 500) {
        @file_put_contents(ADMIN_DIR . '/storage/error.log', '[' . now() . '] ' . $action . ': ' . $ex->getMessage() . ' @' . $ex->getFile() . ':' . $ex->getLine() . "\n", FILE_APPEND);
    }
    json_out(['ok' => false, 'error' => $code === 422 ? $ex->getMessage() : 'Errore interno: ' . $ex->getMessage()], $code);
}
