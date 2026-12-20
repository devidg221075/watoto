<?php
declare(strict_types=1);

/** Slide della home (IT + EN insieme). */
final class Slides
{
    private const PAGES = ['it' => 'index.html', 'en' => 'en/index.html'];

    public static function load(): array
    {
        $it = Site::read(self::PAGES['it']);
        if (!preg_match_all('~<img class="hero-photo hero-slide[^>]*>~i', $it, $m)) {
            return [];
        }
        $out = [];
        foreach ($m[0] as $tag) {
            $src = preg_match('~\s(?:data-)?src="([^"]*)"~', $tag, $x) ? preg_replace('~^(\.\./)+~', '', $x[1]) : '';
            $altIt = preg_match('~data-alt-it="([^"]*)"~', $tag, $x) ? html_entity_decode($x[1], ENT_QUOTES | ENT_HTML5) : '';
            $altEn = preg_match('~data-alt-en="([^"]*)"~', $tag, $x) ? html_entity_decode($x[1], ENT_QUOTES | ENT_HTML5) : '';
            $out[] = ['path' => $src, 'alt_it' => $altIt, 'alt_en' => $altEn];
        }
        return $out;
    }

    public static function build(array $slides, string $lang): array
    {
        $pre = $lang === 'en' ? '../' : '';
        $imgs = '';
        $dots = '';
        foreach ($slides as $i => $s) {
            $n = $i + 1;
            $pos = (($i) % 5) + 1;
            $f = SITE_ROOT . '/' . $s['path'];
            $sz = @getimagesize($f);
            $w = (int)($sz[0] ?? 1600);
            $h = (int)($sz[1] ?? 1067);
            $alt = $lang === 'en' ? $s['alt_en'] : $s['alt_it'];
            $common = ' width="' . $w . '" height="' . $h . '" decoding="async"';
            $altAttrs = ' alt="' . e($alt) . '" data-alt-it="' . e($s['alt_it']) . '" data-alt-en="' . e($s['alt_en']) . '"';
            if ($i === 0) {
                $imgs .= '<img class="hero-photo hero-slide hero-pos-' . $pos . ' is-active" src="' . e($pre . $s['path']) . '"' . $common . ' fetchpriority="high"' . $altAttrs . ' aria-hidden="false">';
            } else {
                $imgs .= '<img class="hero-photo hero-slide hero-pos-' . $pos . '" data-src="' . e($pre . $s['path']) . '"' . $common . $altAttrs . ' aria-hidden="true">';
            }
            $label = ($lang === 'en' ? 'Show image ' : 'Mostra immagine ') . $n;
            $dots .= '<button class="hero-dot' . ($i === 0 ? ' is-active' : '') . '" type="button" data-slide="' . $i . '" aria-label="' . $label . '" aria-pressed="' . ($i === 0 ? 'true' : 'false') . '"' . ($i === 0 ? '' : ' disabled') . '></button>';
        }
        return [$imgs, '<div class="hero-dots">' . $dots . '</div>'];
    }

    public static function save(array $slides): void
    {
        if (count($slides) < 1 || count($slides) > 10) {
            throw new RuntimeException('Servono da 1 a 10 slide.');
        }
        $clean = [];
        foreach ($slides as $s) {
            $p = ltrim((string)($s['path'] ?? ''), '/');
            if (!preg_match('~^assets/img/[A-Za-z0-9._-]+\.(webp|png|jpe?g)$~', $p) || !is_file(SITE_ROOT . '/' . $p)) {
                throw new RuntimeException('Immagine non valida: ' . $p);
            }
            $clean[] = [
                'path' => $p,
                'alt_it' => mb_substr(trim(strip_tags((string)($s['alt_it'] ?? ''))), 0, 220),
                'alt_en' => mb_substr(trim(strip_tags((string)($s['alt_en'] ?? ''))), 0, 220),
            ];
        }
        $files = [];
        foreach (self::PAGES as $lang => $rel) {
            $html = Site::read($rel);
            [$imgs, $dots] = self::build($clean, $lang);
            $new = preg_replace_callback('~(<section class="hero">)(.*?)(<div class="wrap)~s', fn($m) => $m[1] . $imgs . $m[3], $html, 1, $c1);
            $new = preg_replace('~<div class="hero-dots">.*?</div>~s', $dots, (string)$new, 1, $c2);
            if (!$c1 || !$c2 || $new === null) {
                throw new RuntimeException('Struttura delle slide non riconosciuta in ' . $rel);
            }
            $files[$rel] = $new;
        }
        foreach ($files as $rel => $new) {
            Site::snapshot($rel, 'Prima di modifica slide');
            write_atomic(SITE_ROOT . '/' . $rel, $new);
            Site::touchState($rel);
        }
        Site::flush();
        Sitemap::touch('index.html');
    }
}

/** Piè di pagina condiviso da tutte le pagine di una lingua. */
final class Footer
{
    private static function re(): string
    {
        return '~<footer\b[^>]*>.*</footer>~s';
    }

    public static function variants(string $lang): array
    {
        $v = [];
        foreach (Site::pages() as $rel => $m) {
            if ($m['lang'] !== $lang) {
                continue;
            }
            if (preg_match(self::re(), Site::read($rel), $x)) {
                $v[md5($x[0])]['html'] = $x[0];
                $v[md5($x[0])]['pages'][] = $rel;
            }
        }
        uasort($v, fn($a, $b) => count($b['pages']) <=> count($a['pages']));
        return $v;
    }

    public static function load(string $lang): array
    {
        $v = self::variants($lang);
        $ref = reset($v) ?: ['html' => '', 'pages' => []];
        return ['html' => $ref['html'], 'pages' => $ref['pages'], 'others' => array_values(array_map(fn($x) => $x['pages'], array_slice($v, 1)))];
    }

    public static function save(string $lang, string $html): array
    {
        $html = Site::clean($html);
        if (!preg_match('~^<footer\b[^>]*>.*</footer>$~s', $html)) {
            throw new RuntimeException('Il piè di pagina deve iniziare con <footer> e terminare con </footer>.');
        }
        Site::checkMain($html);
        $v = self::variants($lang);
        $ref = reset($v);
        if (!$ref) {
            throw new RuntimeException('Piè di pagina non trovato.');
        }
        $done = [];
        foreach ($ref['pages'] as $rel) {
            $cur = Site::read($rel);
            $new = preg_replace_callback(self::re(), fn() => $html, $cur, 1);
            if ($new !== null && $new !== $cur) {
                Site::snapshot($rel, 'Prima di modifica piè di pagina');
                write_atomic(SITE_ROOT . '/' . $rel, $new);
                $done[] = $rel;
            }
        }
        Site::flush();
        return ['updated' => count($done), 'skipped' => array_merge([], ...array_values(array_map(fn($x) => $x['pages'], array_slice($v, 1)))) ?: []];
    }
}

/** Notizie: creazione, modifica scheda/metadati, eliminazione (IT + EN in coppia). */
final class News
{
    public const LIST = ['it' => 'news-eventi.html', 'en' => 'en/news-eventi.html'];
    private const TPL = ['it' => 'news-wkodv-projects.html', 'en' => 'en/news-wkodv-projects.html'];

    public static function all(): array
    {
        $out = [];
        foreach (Site::pages() as $rel => $m) {
            if ($m['group'] !== 'Notizie' || $m['lang'] !== 'it') {
                continue;
            }
            $en = $m['pair'] ? (Site::pages()[$m['pair']] ?? null) : null;
            $html = Site::read($rel);
            $img = preg_match('~<img class="article-image" src="([^"]*)"~', $html, $x) ? preg_replace('~^(\.\./)+~', '', $x[1]) : '';
            $out[] = [
                'path' => $rel, 'pair' => $m['pair'], 'title_it' => $m['h1'], 'title_en' => $en['h1'] ?? '',
                'date' => $m['news_date'], 'image' => $img, 'needs_review' => $m['needs_review'] || ($en['needs_review'] ?? 0),
            ];
        }
        usort($out, fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']) ?: strcmp($a['path'], $b['path']));
        return $out;
    }

    private static function jsonStr(string $s): string
    {
        return trim((string)json_encode($s, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), '"');
    }

    private static function checkDate(string $d): void
    {
        if (!preg_match('~^\d{4}-\d{2}-\d{2}$~', $d) || !checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4))) {
            throw new RuntimeException('Data non valida.');
        }
    }

    private static function checkImage(string $img): string
    {
        $img = ltrim($img, '/');
        if (!preg_match('~^assets/img/[A-Za-z0-9._-]+\.(webp|png|jpe?g)$~', $img) || !is_file(SITE_ROOT . '/' . $img)) {
            throw new RuntimeException('Immagine non valida: scegline una dalla libreria foto.');
        }
        return $img;
    }

    private static function itDate(string $d): string
    {
        return substr($d, 8, 2) . '/' . substr($d, 5, 2) . '/' . substr($d, 0, 4);
    }

    /** Inserisce/sostituisce la scheda nell'elenco notizie, in ordine di data decrescente. */
    private static function putCard(string $listRel, string $slugFile, ?string $card, string $date): void
    {
        $html = Site::read($listRel);
        $qs = preg_quote($slugFile, '~');
        $html = preg_replace('~<article class="news-card">(?:(?!</article>).)*?href="' . $qs . '"(?:(?!</article>).)*</article>~s', '', $html) ?? $html;
        if ($card !== null) {
            if (!preg_match('~<div class="news-grid">~', $html)) {
                throw new RuntimeException('Elenco notizie non riconosciuto.');
            }
            $pos = null;
            if (preg_match_all('~<article class="news-card">.*?<time datetime="(\d{4}-\d{2}-\d{2})"~s', $html, $m, PREG_OFFSET_CAPTURE)) {
                foreach ($m[1] as $i => $d) {
                    if ($d[0] <= $date) {
                        $pos = $m[0][$i][1];
                        break;
                    }
                }
            }
            if ($pos === null) {
                $last = strrpos($html, '</article>');
                $pos = $last !== false ? $last + strlen('</article>') : strpos($html, '<div class="news-grid">') + strlen('<div class="news-grid">');
            }
            $html = substr($html, 0, $pos) . $card . substr($html, $pos);
        }
        Site::snapshot($listRel, 'Elenco notizie');
        write_atomic(SITE_ROOT . '/' . $listRel, $html);
        Site::touchState($listRel);
    }

    private static function card(string $lang, string $file, string $date, string $title, string $img): string
    {
        $pre = $lang === 'en' ? '../' : '';
        $read = $lang === 'en' ? 'Read the story ↗' : 'Leggi la notizia ↗';
        return '<article class="news-card"><img src="' . e($pre . $img) . '" alt="" loading="lazy" width="800" height="500" decoding="async"><div class="news-copy"><time datetime="' . e($date) . '">' . self::itDate($date) . '</time><h3>' . e($title) . '</h3><a class="news-link" href="' . e($file) . '">' . $read . '</a></div></article>';
    }

    private static function render(string $lang, array $d, string $itFile, string $enFile): string
    {
        $tplRel = self::TPL[$lang];
        if (!is_file(SITE_ROOT . '/' . $tplRel)) {
            throw new RuntimeException('Modello notizia non trovato (' . $tplRel . ').');
        }
        $html = Site::read($tplRel);
        $old = Site::meta($tplRel, $html);
        $title = trim($d['title_' . $lang]);
        $desc = trim($d['desc_' . $lang]);
        $selfFile = $lang === 'en' ? $enFile : $itFile;
        $oldSelfUrl = Site::pathToUrl($tplRel);
        $oldItUrl = Site::pathToUrl(self::TPL['it']);
        $newSelfUrl = Site::pathToUrl(($lang === 'en' ? 'en/' : '') . $selfFile);
        $newItUrl = Site::pathToUrl($itFile);
        $newEnUrl = Site::pathToUrl('en/' . $enFile);
        $oldEnUrl = Site::pathToUrl(self::TPL['en']);

        // indirizzi: prima i più lunghi/specifici (anche nelle versioni codificate dei link di condivisione)
        $pairs = [
            [rawurlencode($oldEnUrl), rawurlencode($newEnUrl)],
            [rawurlencode($oldItUrl), rawurlencode($newItUrl)],
            [$oldEnUrl, $newEnUrl],
            [$oldItUrl, $newItUrl],
        ];
        foreach ($pairs as [$a, $b]) {
            $html = str_replace($a, $b, $html);
        }
        // collegamenti relativi alla stessa pagina o alla controparte
        $html = str_replace('"' . basename(self::TPL['it']) . '"', '"' . $selfFile . '"', $html);

        // titolo e testi
        $oldH1 = $old['h1'];
        $html = str_replace(rawurlencode($oldH1), rawurlencode($title), $html);
        $html = str_replace(e($oldH1), e($title), $html);
        $html = str_replace(self::jsonStr($oldH1), self::jsonStr($title), $html);
        $html = preg_replace_callback('~<h1[^>]*>.*?</h1>~is', fn($m) => '<h1>' . e($title) . '</h1>', $html, 1) ?? $html;
        $html = preg_replace_callback('~<time datetime="[^"]*">[^<]*</time>~', fn() => '<time datetime="' . e($d['date']) . '">' . self::itDate($d['date']) . '</time>', $html, 1) ?? $html;
        $html = preg_replace_callback('~<meta name="description" content="[^"]*"~i', fn() => '<meta name="description" content="' . e($desc) . '"', $html, 1) ?? $html;
        $html = preg_replace_callback('~<meta property="og:description" content="[^"]*"~i', fn() => '<meta property="og:description" content="' . e($desc) . '"', $html, 1) ?? $html;
        $pre = $lang === 'en' ? '../' : '';
        // immagine
        $imgAbs = base_url() . '/' . $d['image'];
        $html = preg_replace_callback('~<meta property="og:image" content="[^"]*"~i', fn() => '<meta property="og:image" content="' . e($imgAbs) . '"', $html, 1) ?? $html;
        $sz = @getimagesize(SITE_ROOT . '/' . $d['image']);
        $iw = (int)($sz[0] ?? 800);
        $ih = (int)($sz[1] ?? 600);
        $html = preg_replace_callback('~(<meta property="og:image:width" content=")[^"]*(")~i', fn($m) => $m[1] . $iw . $m[2], $html, 1) ?? $html;
        $html = preg_replace_callback('~(<meta property="og:image:height" content=")[^"]*(")~i', fn($m) => $m[1] . $ih . $m[2], $html, 1) ?? $html;
        $html = preg_replace_callback('~<img class="article-image" src="[^"]*" alt="[^"]*"(?: width="\d+" height="\d+")?~', fn() => '<img class="article-image" src="' . e($pre . $d['image']) . '" alt="' . e($d['imgalt_' . $lang] ?? '') . '" width="800" height="600"', $html, 1) ?? $html;
        // corpo
        $body = Site::clean((string)$d['body_' . $lang]);
        if (trim(strip_tags($body)) === '') {
            throw new RuntimeException('Il testo della notizia (' . strtoupper($lang) . ') è vuoto.');
        }
        $cnt = 0;
        $html = preg_replace_callback('~(<div class="article-copy">)(.*?)(<div class="share">)~s', fn($m) => $m[1] . $body . $m[3], $html, 1, $cnt) ?? $html;
        if (!$cnt) {
            throw new RuntimeException('Struttura del modello notizia non riconosciuta.');
        }
        // titolo SEO: "Titolo – News | Watoto Kenya ODV" (suffisso del modello)
        return $html;
    }

    public static function create(array $d): array
    {
        foreach (['title_it', 'title_en', 'desc_it', 'desc_en', 'body_it', 'body_en'] as $k) {
            $d[$k] = (string)($d[$k] ?? '');
            if (trim(strip_tags($d[$k])) === '') {
                throw new RuntimeException('Compila tutti i campi in italiano e in inglese (' . $k . ').');
            }
        }
        $d['date'] = (string)($d['date'] ?? '');
        self::checkDate($d['date']);
        $d['image'] = self::checkImage((string)($d['image'] ?? ''));
        $itFile = 'news-' . slugify($d['title_it']) . '.html';
        $enFile = 'news-' . slugify($d['title_en']) . '.html';
        if (is_file(SITE_ROOT . '/' . $itFile) || is_file(SITE_ROOT . '/en/' . $enFile)) {
            throw new RuntimeException('Esiste già una notizia con un titolo molto simile: cambia leggermente il titolo.');
        }
        $itHtml = self::render('it', $d, $itFile, $enFile);
        $enHtml = self::render('en', $d, $itFile, $enFile);
        write_atomic(SITE_ROOT . '/' . $itFile, $itHtml);
        write_atomic(SITE_ROOT . '/en/' . $enFile, $enHtml);
        self::putCard(self::LIST['it'], $itFile, self::card('it', $itFile, $d['date'], $d['title_it'], $d['image']), $d['date']);
        self::putCard(self::LIST['en'], $enFile, self::card('en', $enFile, $d['date'], $d['title_en'], $d['image']), $d['date']);
        Site::flush();
        Site::touchState($itFile);
        Site::touchState('en/' . $enFile);
        DB::q('UPDATE {p}page_state SET needs_review = 0 WHERE path IN (?, ?)', [$itFile, 'en/' . $enFile]);
        Sitemap::rebuild([$itFile, 'en/' . $enFile, self::LIST['it'], self::LIST['en']]);
        return ['it' => $itFile, 'en' => 'en/' . $enFile];
    }

    /** Modifica titolo, data, immagine, descrizione (scheda + pagina) di una coppia. */
    public static function update(string $itRel, array $d): void
    {
        $meta = Site::pages()[$itRel] ?? null;
        if (!$meta || $meta['group'] !== 'Notizie' || !$meta['pair']) {
            throw new RuntimeException('Notizia non trovata.');
        }
        $d['date'] = (string)($d['date'] ?? '');
        self::checkDate($d['date']);
        $d['image'] = self::checkImage((string)($d['image'] ?? ''));
        foreach (['it' => $itRel, 'en' => $meta['pair']] as $lang => $rel) {
            $title = trim((string)($d['title_' . $lang] ?? ''));
            $desc = trim((string)($d['desc_' . $lang] ?? ''));
            if ($title === '') {
                throw new RuntimeException('Il titolo (' . strtoupper($lang) . ') è obbligatorio.');
            }
            $html = Site::read($rel);
            $m = Site::meta($rel, $html);
            $parts = Site::parts($html);
            $main = $parts['main'];
            $pre = $lang === 'en' ? '../' : '';
            $main = preg_replace_callback('~<h1[^>]*>.*?</h1>~is', fn() => '<h1>' . e($title) . '</h1>', $main, 1) ?? $main;
            $main = preg_replace_callback('~<time datetime="[^"]*">[^<]*</time>~', fn() => '<time datetime="' . e($d['date']) . '">' . self::itDate($d['date']) . '</time>', $main, 1) ?? $main;
            $main = preg_replace_callback('~(<img class="article-image" src=")[^"]*(")~', fn($x) => $x[1] . e($pre . $d['image']) . $x[2], $main, 1) ?? $main;
            $newTitle = str_replace(e($m['h1']), e($title), e($m['title']));
            $newTitle = html_entity_decode($newTitle, ENT_QUOTES | ENT_HTML5);
            Site::save($rel, ['main' => $main, 'title' => $newTitle, 'description' => $desc !== '' ? $desc : $m['description'], 'og_image' => $d['image']]);
            // titolo nelle condivisioni e nel breadcrumb già gestiti da save(); aggiorna link di condivisione
            $h2 = Site::read($rel);
            $h2 = str_replace(rawurlencode($m['h1']), rawurlencode($title), $h2);
            write_atomic(SITE_ROOT . '/' . $rel, $h2);
            $file = basename($rel);
            self::putCard(self::LIST[$lang], $file, self::card($lang, $file, $d['date'], $title, $d['image']), $d['date']);
        }
        Site::flush();
        DB::q('UPDATE {p}page_state SET needs_review = 0 WHERE path IN (?, ?)', [$itRel, $meta['pair']]);
        Sitemap::rebuild([$itRel, $meta['pair'], self::LIST['it'], self::LIST['en']]);
    }

    public static function delete(string $itRel): void
    {
        $meta = Site::pages()[$itRel] ?? null;
        if (!$meta || $meta['group'] !== 'Notizie') {
            throw new RuntimeException('Notizia non trovata.');
        }
        $targets = array_filter([$itRel, $meta['pair']]);
        foreach ($targets as $rel) {
            Site::snapshot($rel, 'Eliminata');
            self::putCard(self::LIST[Site::pages()[$rel]['lang']], basename($rel), null, '');
        }
        foreach ($targets as $rel) {
            @unlink(SITE_ROOT . '/' . $rel);
            DB::q('DELETE FROM {p}page_state WHERE path = ?', [$rel]);
        }
        Site::flush();
        Sitemap::rebuild();
    }
}
