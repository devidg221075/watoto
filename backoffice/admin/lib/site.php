<?php
declare(strict_types=1);

/**
 * Motore del sito: scansione delle pagine HTML, lettura, salvataggio con versioni,
 * sanificazione, sitemap. Le pagine restano file statici (nessun cambiamento per SEO/velocità).
 */
final class Site
{
    private static ?array $cache = null;

    /* ------------------------------------------------------------ percorsi */

    public static function validPath(string $rel): bool
    {
        return (bool)preg_match('~^(en/)?[a-z0-9][a-z0-9._-]*\.html$~i', $rel) && !str_contains($rel, '..');
    }

    public static function file(string $rel): string
    {
        if (!self::validPath($rel)) {
            throw new InvalidArgumentException('Percorso pagina non valido.');
        }
        $f = SITE_ROOT . '/' . $rel;
        if (!is_file($f)) {
            throw new RuntimeException('Pagina non trovata: ' . $rel);
        }
        return $f;
    }

    public static function read(string $rel): string
    {
        $c = file_get_contents(self::file($rel));
        if ($c === false) {
            throw new RuntimeException('Impossibile leggere ' . $rel);
        }
        return $c;
    }

    public static function urlToPath(string $url): ?string
    {
        $base = base_url();
        if (str_starts_with($url, $base)) {
            $url = substr($url, strlen($base));
        }
        $url = ltrim(preg_replace('~[?#].*$~', '', $url) ?? '', '/');
        if ($url === '') {
            return 'index.html';
        }
        if ($url === 'en/' || $url === 'en') {
            return 'en/index.html';
        }
        return self::validPath($url) ? $url : null;
    }

    public static function pathToUrl(string $rel): string
    {
        if ($rel === 'index.html') {
            return base_url() . '/';
        }
        if ($rel === 'en/index.html') {
            return base_url() . '/en/';
        }
        return base_url() . '/' . $rel;
    }

    /* ------------------------------------------------------------ scansione */

    public static function group(string $rel): string
    {
        $f = basename($rel);
        if ($f === 'index.html') return 'Home';
        if ($f === '404.html') return 'Sistema';
        if (in_array($f, ['chi-siamo.html', 'vision-mission.html', 'organizzazione.html', 'bilancio.html', 'storia-george.html'], true)) return 'Chi siamo';
        if (str_starts_with($f, 'progett')) return 'Progetti';
        if ($f === 'collaborazioni.html') return 'Collaborazioni';
        if ($f === 'news-eventi.html') return 'News ed eventi';
        if (str_starts_with($f, 'news-')) return 'Notizie';
        if ($f === 'contatti.html') return 'Contatti';
        if ($f === 'sostienici.html') return 'Sostienici';
        if (in_array($f, ['privacy.html', 'cookie-policy.html'], true)) return 'Pagine legali';
        return 'Altre pagine';
    }

    public static function meta(string $rel, string $html): array
    {
        $m = ['path' => $rel, 'lang' => str_starts_with($rel, 'en/') ? 'en' : 'it'];
        if (preg_match('~<html[^>]*\blang="([a-z-]+)"~i', $html, $x)) {
            $m['lang'] = strtolower(substr($x[1], 0, 2));
        }
        $m['title'] = preg_match('~<title>(.*?)</title>~is', $html, $x) ? html_entity_decode($x[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        $m['description'] = preg_match('~<meta\s+name="description"\s+content="([^"]*)"~i', $html, $x) ? html_entity_decode($x[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
        $m['h1'] = preg_match('~<h1[^>]*>(.*?)</h1>~is', $html, $x) ? trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', ' ', $x[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) : '';
        $m['og_image'] = preg_match('~<meta\s+property="og:image"\s+content="([^"]*)"~i', $html, $x) ? $x[1] : '';
        $other = $m['lang'] === 'it' ? 'en' : 'it';
        $m['pair'] = null;
        if (preg_match('~<link\s+rel="alternate"\s+hreflang="' . $other . '"\s+href="([^"]*)"~i', $html, $x)) {
            $p = self::urlToPath(html_entity_decode($x[1]));
            if ($p && is_file(SITE_ROOT . '/' . $p)) {
                $m['pair'] = $p;
            }
        }
        $m['group'] = self::group($rel);
        $m['hidden'] = (bool)preg_match('~<meta\s+name="robots"\s+content="[^"]*noindex~i', $html);
        $m['news_date'] = preg_match('~<time datetime="(\d{4}-\d{2}-\d{2})"~', $html, $x) ? $x[1] : null;
        return $m;
    }

    /** Elenco di tutte le pagine (con cache per richiesta). */
    public static function pages(bool $fresh = false): array
    {
        if (self::$cache !== null && !$fresh) {
            return self::$cache;
        }
        $out = [];
        foreach (array_merge(glob(SITE_ROOT . '/*.html') ?: [], glob(SITE_ROOT . '/en/*.html') ?: []) as $f) {
            $rel = ltrim(substr($f, strlen(SITE_ROOT)), '/');
            if (!self::validPath($rel)) {
                continue;
            }
            $html = file_get_contents($f);
            if ($html === false) {
                continue;
            }
            $m = self::meta($rel, $html);
            $m['mtime'] = filemtime($f) ?: 0;
            $m['size'] = strlen($html);
            $out[$rel] = $m;
        }
        ksort($out);
        $states = [];
        try {
            foreach (DB::all('SELECT * FROM {p}page_state') as $s) {
                $states[$s['path']] = $s;
            }
        } catch (Throwable) {
        }
        foreach ($out as $rel => &$m) {
            $s = $states[$rel] ?? null;
            $m['needs_review'] = $s ? (int)$s['needs_review'] : 0;
            $m['last_edit_at'] = $s['last_edit_at'] ?? null;
            $m['last_edit_by'] = $s['last_edit_by'] ?? null;
        }
        unset($m);
        return self::$cache = $out;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /* ----------------------------------------------------------- parti pagina */

    /** Scompone una pagina in testa, intestazione, <main>, piè di pagina. */
    public static function parts(string $html): array
    {
        if (!preg_match('~^(.*?<body[^>]*>)(.*?)(<main\b[^>]*>)(.*)(</main>)(.*)$~is', $html, $x)) {
            throw new RuntimeException('Struttura della pagina non riconosciuta (manca <main>).');
        }
        $head = '';
        if (preg_match('~<head>(.*?)</head>~is', $x[1], $h)) {
            $head = $h[1];
        }
        return [
            'before' => $x[1], 'header' => $x[2], 'main_open' => $x[3], 'main' => $x[4],
            'main_close' => $x[5], 'footer' => $x[6], 'head' => $head,
        ];
    }

    public static function stylesheets(string $head): array
    {
        preg_match_all('~<link\s+rel="stylesheet"\s+href="([^"]+)"~i', $head, $m);
        return $m[1] ?? [];
    }

    /* --------------------------------------------------------- sanificazione */

    public static function clean(string $html): string
    {
        // elementi pericolosi o inutili in un contenuto: il sito ha CSP senza script/stili inline
        $html = preg_replace('~<(script|style|iframe|object|embed|base|meta|link|noscript)\b[^>]*>.*?</\1\s*>~is', '', $html) ?? $html;
        $html = preg_replace('~<(script|style|iframe|object|embed|base|meta|link)\b[^>]*/?>~i', '', $html) ?? $html;
        // attributi evento e stili inline
        $html = preg_replace('~\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $html) ?? $html;
        $html = preg_replace('~\s+style\s*=\s*("[^"]*"|\'[^\']*\')~i', '', $html) ?? $html;
        // residui dell'editor
        $html = preg_replace('~\s+contenteditable\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)~i', '', $html) ?? $html;
        $html = preg_replace('~\s+data-ed[a-z-]*\s*=\s*("[^"]*"|\'[^\']*\')~i', '', $html) ?? $html;
        $html = preg_replace('~\s+(spellcheck|draggable)\s*=\s*"[^"]*"~i', '', $html) ?? $html;
        $html = preg_replace_callback('~\sclass="([^"]*)"~i', function ($m) {
            $c = preg_split('~\s+~', trim($m[1])) ?: [];
            $c = array_filter($c, fn($t) => $t !== '' && !str_starts_with($t, 'ed-'));
            return $c ? ' class="' . implode(' ', $c) . '"' : '';
        }, $html) ?? $html;
        // URL pericolosi
        $html = preg_replace_callback('~\s(href|src|action|formaction|poster|xlink:href)\s*=\s*("([^"]*)"|\'([^\']*)\')~i', function ($m) {
            $v = html_entity_decode($m[3] !== '' ? $m[3] : ($m[4] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $v = preg_replace('~[\x00-\x20]+~', '', $v) ?? '';
            if (preg_match('~^(javascript|vbscript|data:text|data:application)~i', $v)) {
                return ' ' . $m[1] . '="#"';
            }
            return $m[0];
        }, $html) ?? $html;
        return trim($html);
    }

    /** Controllo di coerenza: tag di sezione bilanciati e almeno un contenuto. */
    public static function checkMain(string $main): void
    {
        if (trim(strip_tags($main)) === '' && !preg_match('~<img|<video~i', $main)) {
            throw new RuntimeException('Il contenuto della pagina non può essere vuoto.');
        }
        foreach (['section', 'div', 'article', 'header', 'ul', 'ol', 'table', 'figure'] as $t) {
            $o = preg_match_all('~<' . $t . '\b~i', $main);
            $c = preg_match_all('~</' . $t . '\s*>~i', $main);
            if ($o !== $c) {
                throw new RuntimeException("Struttura non valida: i tag <$t> non sono bilanciati ($o aperti, $c chiusi).");
            }
        }
    }

    /* ----------------------------------------------------------- salvataggio */

    public static function snapshot(string $rel, ?string $note = null): int
    {
        $html = self::read($rel);
        $u = current_user();
        return DB::insert('revisions', [
            'path' => $rel,
            'content' => gzcompress($html, 6),
            'size' => strlen($html),
            'user_id' => $u['id'] ?? null,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private static function setMetaTag(string $html, string $attr, string $name, string $value): string
    {
        $re = '~(<meta\s+' . $attr . '="' . preg_quote($name, '~') . '"\s+content=")([^"]*)(")~i';
        return preg_replace_callback($re, fn($m) => $m[1] . e($value) . $m[3], $html, 1) ?? $html;
    }

    public static function save(string $rel, array $in): array
    {
        $file = self::file($rel);
        $html = self::read($rel);
        $old = self::meta($rel, $html);
        $parts = self::parts($html);

        $new = $html;
        if (isset($in['main'])) {
            $main = self::clean((string)$in['main']);
            self::checkMain($main);
            $new = $parts['before'] . $parts['header'] . $parts['main_open'] . $main . $parts['main_close'] . $parts['footer'];
        }
        if (isset($in['title'])) {
            $title = trim(preg_replace('~\s+~', ' ', strip_tags((string)$in['title'])) ?? '');
            if ($title === '') {
                throw new RuntimeException('Il titolo della pagina (SEO) non può essere vuoto.');
            }
            $new = preg_replace_callback('~<title>.*?</title>~is', fn() => '<title>' . e($title) . '</title>', $new, 1) ?? $new;
            $new = self::setMetaTag($new, 'property', 'og:title', $title);
        }
        if (isset($in['description'])) {
            $d = trim(preg_replace('~\s+~', ' ', strip_tags((string)$in['description'])) ?? '');
            $new = self::setMetaTag($new, 'name', 'description', $d);
            $new = self::setMetaTag($new, 'property', 'og:description', $d);
        }
        if (isset($in['og_image']) && $in['og_image'] !== '') {
            $img = ltrim((string)$in['og_image'], '/');
            if (!preg_match('~^assets/[a-z0-9/_.-]+\.(webp|png|jpe?g)$~i', $img) || !is_file(SITE_ROOT . '/' . $img)) {
                throw new RuntimeException('Immagine social non valida.');
            }
            $new = self::setMetaTag($new, 'property', 'og:image', base_url() . '/' . $img);
        }
        // breadcrumb JSON-LD: mantieni allineato il nome pagina al titolo principale
        if (isset($in['main'])) {
            $h1new = preg_match('~<h1[^>]*>(.*?)</h1>~is', $new, $x) ? trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags(preg_replace('~<br\s*/?>~i', ' ', $x[1])), ENT_QUOTES | ENT_HTML5, 'UTF-8'))) : '';
            if ($old['h1'] !== '' && $h1new !== '' && $h1new !== $old['h1']) {
                $o = trim(json_encode($old['h1'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '"');
                $n = trim(json_encode($h1new, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '"');
                $new = str_replace('"name":"' . $o . '"', '"name":"' . $n . '"', $new);
            }
        }
        if ($new === $html) {
            return ['changed' => false, 'revision' => null];
        }
        $rev = self::snapshot($rel, $in['note'] ?? null);
        write_atomic($file, $new);
        self::touchState($rel, $old);
        self::flush();
        Sitemap::touch($rel);
        return ['changed' => true, 'revision' => $rev];
    }

    public static function touchState(string $rel, ?array $meta = null): void
    {
        $meta ??= self::meta($rel, self::read($rel));
        $u = current_user();
        $by = $u['name'] ?? 'sistema';
        $pair = $meta['pair'] ?? null;
        DB::q(
            'INSERT INTO {p}page_state (path, pair_path, lang, needs_review, last_edit_at, last_edit_by) VALUES (?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE pair_path = VALUES(pair_path), lang = VALUES(lang), needs_review = 0, last_edit_at = VALUES(last_edit_at), last_edit_by = VALUES(last_edit_by)',
            [$rel, $pair, $meta['lang'], 0, now(), $by]
        );
        if ($pair) {
            DB::q(
                'INSERT INTO {p}page_state (path, pair_path, lang, needs_review) VALUES (?,?,?,1)
                 ON DUPLICATE KEY UPDATE needs_review = 1, pair_path = VALUES(pair_path)',
                [$pair, $rel, $meta['lang'] === 'it' ? 'en' : 'it']
            );
        }
    }

    public static function revisions(string $rel, int $limit = 30): array
    {
        return DB::all(
            'SELECT r.id, r.size, r.note, r.created_at, u.name AS user_name FROM {p}revisions r
             LEFT JOIN {p}users u ON u.id = r.user_id WHERE r.path = ? ORDER BY r.id DESC LIMIT ' . (int)$limit,
            [$rel]
        );
    }

    public static function restore(string $rel, int $revId): void
    {
        $r = DB::one('SELECT content FROM {p}revisions WHERE id = ? AND path = ?', [$revId, $rel]);
        if (!$r) {
            throw new RuntimeException('Versione non trovata.');
        }
        $html = @gzuncompress($r['content']);
        if ($html === false || !str_contains($html, '<main')) {
            throw new RuntimeException('La versione selezionata non è leggibile.');
        }
        $file = SITE_ROOT . '/' . $rel;
        if (is_file($file)) {
            self::snapshot($rel, 'Prima del ripristino');
        }
        write_atomic($file, $html);
        self::touchState($rel);
        self::flush();
        Sitemap::touch($rel);
    }
}

/**
 * Sitemap: rigenerata dalle pagine reali, con hreflang IT/EN, priorità e date.
 */
final class Sitemap
{
    public static function priorityFor(string $rel, array $existing): string
    {
        $url = Site::pathToUrl($rel);
        if (isset($existing[$url]['priority'])) {
            return $existing[$url]['priority'];
        }
        $g = Site::group($rel);
        return match ($g) {
            'Home' => '1.0', 'Pagine legali' => '0.3', 'Notizie' => '0.5', default => '0.8',
        };
    }

    public static function parse(): array
    {
        $f = SITE_ROOT . '/sitemap.xml';
        $out = [];
        if (!is_file($f)) {
            return $out;
        }
        preg_match_all('~<url><loc>([^<]*)</loc>(?:<lastmod>([^<]*)</lastmod>)?(?:<priority>([^<]*)</priority>)?~', (string)file_get_contents($f), $m, PREG_SET_ORDER);
        foreach ($m as $r) {
            $out[html_entity_decode($r[1])] = ['lastmod' => $r[2] ?? '', 'priority' => $r[3] ?? ''];
        }
        return $out;
    }

    public static function touch(string $rel): void
    {
        // aggiorna solo la data dell'indirizzo modificato (e della sua traduzione); ricostruisce l'elenco
        try {
            self::rebuild([$rel]);
        } catch (Throwable $e) {
            error_log('[wk-admin] sitemap: ' . $e->getMessage());
        }
    }

    public static function excluded(): array
    {
        $j = json_decode((string)setting('sitemap_exclude', '[]'), true);
        return is_array($j) ? array_values(array_filter($j, 'is_string')) : [];
    }

    /** Righe per l'editor: una per pagina del sito, con i valori attuali. */
    public static function rows(): array
    {
        $ex = array_flip(self::excluded());
        $cur = self::parse();
        $rows = [];
        foreach (Site::pages(true) as $rel => $m) {
            if ($rel === '404.html' || $m['hidden']) {
                continue;
            }
            $url = Site::pathToUrl($rel);
            $rows[] = [
                'path' => $rel, 'url' => $url, 'title' => $m['h1'] ?: $rel, 'lang' => $m['lang'], 'group' => $m['group'],
                'include' => !isset($ex[$url]), 'priority' => $cur[$url]['priority'] ?? self::priorityFor($rel, $cur),
                'lastmod' => $cur[$url]['lastmod'] ?? date('Y-m-d', (int)$m['mtime']),
            ];
        }
        return $rows;
    }

    public static function rebuild(array $touched = [], array $over = []): int
    {
        Site::flush();
        $pages = Site::pages(true);
        $existing = self::parse();
        $today = date('Y-m-d');
        $touchedUrls = [];
        foreach ($touched as $t) {
            $touchedUrls[Site::pathToUrl($t)] = true;
        }
        $excluded = array_flip(self::excluded());
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        $n = 0;
        foreach ($pages as $rel => $m) {
            if ($rel === '404.html' || $m['hidden']) {
                continue;
            }
            $url = Site::pathToUrl($rel);
            if (isset($excluded[$url])) {
                continue;
            }
            $last = $over[$url]['lastmod'] ?? (isset($touchedUrls[$url]) ? $today : ($existing[$url]['lastmod'] ?? date('Y-m-d', (int)$m['mtime'])));
            if (isset($over[$url]['priority'])) {
                $existing[$url]['priority'] = $over[$url]['priority'];
            }
            $it = $m['lang'] === 'it' ? $rel : ($m['pair'] ?? null);
            $en = $m['lang'] === 'en' ? $rel : ($m['pair'] ?? null);
            $line = '<url><loc>' . e($url) . '</loc><lastmod>' . e($last) . '</lastmod><priority>' . e(self::priorityFor($rel, $existing)) . '</priority>';
            if ($it && $en && !isset($excluded[Site::pathToUrl($it)]) && !isset($excluded[Site::pathToUrl($en)])) {
                $line .= '<xhtml:link rel="alternate" hreflang="it" href="' . e(Site::pathToUrl($it)) . '"/>'
                    . '<xhtml:link rel="alternate" hreflang="en" href="' . e(Site::pathToUrl($en)) . '"/>'
                    . '<xhtml:link rel="alternate" hreflang="x-default" href="' . e(Site::pathToUrl($it)) . '"/>';
            }
            $x .= $line . '</url>' . "\n";
            $n++;
        }
        $x .= '</urlset>' . "\n";
        write_atomic(SITE_ROOT . '/sitemap.xml', $x);
        return $n;
    }

    /** Applica le righe (include/priorità/data) e riscrive sitemap.xml e l'elenco delle esclusioni. */
    public static function applyRows(array $rows): array
    {
        $known = [];
        foreach (Site::pages(true) as $rel => $m) {
            $known[Site::pathToUrl($rel)] = $rel;
        }
        $ex = [];
        $over = [];
        foreach ($rows as $r) {
            $url = (string)($r['url'] ?? '');
            if (!isset($known[$url])) {
                throw new RuntimeException('Indirizzo non appartenente al sito: ' . $url);
            }
            if (empty($r['include'])) {
                $ex[] = $url;
            }
            $pr = (string)($r['priority'] ?? '');
            if (!preg_match('~^(0(\.\d)?|1(\.0)?)$~', $pr)) {
                throw new RuntimeException('Priorità non valida per ' . $url . ' (usa un valore da 0.0 a 1.0).');
            }
            $lm = (string)($r['lastmod'] ?? '');
            $d = DateTime::createFromFormat('Y-m-d', $lm);
            if (!$d || $d->format('Y-m-d') !== $lm) {
                throw new RuntimeException('Data non valida per ' . $url . ' (formato AAAA-MM-GG).');
            }
            $over[$url] = ['priority' => number_format((float)$pr, 1, '.', ''), 'lastmod' => $lm];
        }
        set_setting('sitemap_exclude', json_encode($ex, JSON_UNESCAPED_SLASHES));
        $n = self::rebuild([], $over);
        return ['count' => $n, 'excluded' => count($ex)];
    }

    /** Legge un XML sitemap modificato a mano e lo traduce in righe (le pagine assenti risultano escluse). */
    public static function rowsFromXml(string $xml): array
    {
        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $ok = $dom->loadXML($xml, LIBXML_NONET);
        $errs = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok || !$dom->documentElement || $dom->documentElement->localName !== 'urlset') {
            throw new RuntimeException('XML non valido' . ($errs ? ': ' . trim($errs[0]->message) . ' (riga ' . $errs[0]->line . ')' : '') . '. Deve iniziare con <urlset>.');
        }
        $found = [];
        foreach ($dom->getElementsByTagName('url') as $u) {
            $loc = trim((string)($u->getElementsByTagName('loc')->item(0)->textContent ?? ''));
            $found[$loc] = [
                'priority' => trim((string)($u->getElementsByTagName('priority')->item(0)->textContent ?? '')),
                'lastmod' => trim((string)($u->getElementsByTagName('lastmod')->item(0)->textContent ?? '')),
            ];
        }
        $rows = self::rows();
        $urls = array_column($rows, 'url');
        foreach (array_keys($found) as $loc) {
            if (!in_array($loc, $urls, true)) {
                throw new RuntimeException('L’indirizzo ' . $loc . ' non corrisponde a nessuna pagina del sito: la sitemap può contenere solo pagine esistenti.');
            }
        }
        foreach ($rows as &$r) {
            if (isset($found[$r['url']])) {
                $r['include'] = true;
                $r['priority'] = $found[$r['url']]['priority'] !== '' ? $found[$r['url']]['priority'] : $r['priority'];
                $r['lastmod'] = $found[$r['url']]['lastmod'] !== '' ? $found[$r['url']]['lastmod'] : $r['lastmod'];
            } else {
                $r['include'] = false;
            }
        }
        return $rows;
    }
}
