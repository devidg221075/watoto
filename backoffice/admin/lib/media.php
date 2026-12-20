<?php
declare(strict_types=1);

/** Libreria foto e documenti (assets/img, assets/docs). */
final class Media
{
    public const IMG_DIR = 'assets/img';
    public const DOC_DIR = 'assets/docs';
    private const PROTECTED = ['logo-watoto-odv.webp', 'logo-watoto-odv.png', 'logo-watoto-odv-light.webp'];

    public static function validName(string $n): bool
    {
        return (bool)preg_match('~^[a-z0-9][a-z0-9._-]*\.(webp|png|jpe?g|gif|svg|pdf)$~i', $n);
    }

    /** Conteggio utilizzi: nome file => elenco pagine. */
    public static function usage(): array
    {
        $use = [];
        foreach (Site::pages() as $rel => $m) {
            $html = (string)@file_get_contents(SITE_ROOT . '/' . $rel);
            if (preg_match_all('~assets/(?:img|docs)/([A-Za-z0-9._-]+)~', $html, $x)) {
                foreach (array_unique($x[1]) as $f) {
                    $use[$f][] = $rel;
                }
            }
        }
        foreach (glob(SITE_ROOT . '/assets/css/*.css') ?: [] as $css) {
            if (preg_match_all('~assets/img/([A-Za-z0-9._-]+)~', (string)file_get_contents($css), $x)) {
                foreach (array_unique($x[1]) as $f) {
                    $use[$f][] = 'css';
                }
            }
        }
        return $use;
    }

    public static function listImages(): array
    {
        $use = self::usage();
        $out = [];
        foreach (glob(SITE_ROOT . '/' . self::IMG_DIR . '/*') ?: [] as $f) {
            $name = basename($f);
            if (!self::validName($name) || str_ends_with(strtolower($name), '.pdf')) {
                continue;
            }
            $w = $h = 0;
            if (!str_ends_with(strtolower($name), '.svg')) {
                $s = @getimagesize($f);
                $w = (int)($s[0] ?? 0);
                $h = (int)($s[1] ?? 0);
            }
            $out[] = [
                'name' => $name, 'path' => self::IMG_DIR . '/' . $name, 'w' => $w, 'h' => $h,
                'size' => (int)filesize($f), 'mtime' => (int)filemtime($f),
                'used' => count($use[$name] ?? []), 'pages' => array_slice($use[$name] ?? [], 0, 8),
                'protected' => in_array($name, self::PROTECTED, true),
            ];
        }
        usort($out, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        return $out;
    }

    public static function listDocs(): array
    {
        $use = self::usage();
        $out = [];
        foreach (glob(SITE_ROOT . '/' . self::DOC_DIR . '/*.pdf') ?: [] as $f) {
            $n = basename($f);
            $out[] = ['name' => $n, 'path' => self::DOC_DIR . '/' . $n, 'size' => (int)filesize($f), 'mtime' => (int)filemtime($f), 'used' => count($use[$n] ?? []), 'pages' => array_slice($use[$n] ?? [], 0, 8)];
        }
        usort($out, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
        return $out;
    }

    private static function uniqueName(string $dir, string $base, string $ext): string
    {
        $name = $base . '.' . $ext;
        $i = 2;
        while (is_file($dir . '/' . $name)) {
            $name = $base . '-' . $i++ . '.' . $ext;
        }
        return $name;
    }

    public static function uploadImage(array $file, int $maxWidth = 1800): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $msg = [UPLOAD_ERR_INI_SIZE => 'File troppo grande per il server (limite upload_max_filesize).', UPLOAD_ERR_FORM_SIZE => 'File troppo grande.', UPLOAD_ERR_NO_FILE => 'Nessun file ricevuto.'][$file['error'] ?? 4] ?? 'Caricamento non riuscito (codice ' . ($file['error'] ?? '?') . ').';
            throw new RuntimeException($msg);
        }
        if ($file['size'] > 20 * 1048576) {
            throw new RuntimeException('Immagine troppo grande (massimo 20 MB).');
        }
        $tmp = $file['tmp_name'];
        $info = @getimagesize($tmp);
        if (!$info) {
            throw new RuntimeException('Il file non è un’immagine valida (JPG, PNG, WebP o GIF).');
        }
        $type = $info[2];
        $src = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($tmp),
            IMAGETYPE_PNG => @imagecreatefrompng($tmp),
            IMAGETYPE_WEBP => @imagecreatefromwebp($tmp),
            IMAGETYPE_GIF => @imagecreatefromgif($tmp),
            default => false,
        };
        if (!$src) {
            throw new RuntimeException('Formato immagine non supportato. Usa JPG, PNG, WebP o GIF.');
        }
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $ex = @exif_read_data($tmp);
            $o = (int)($ex['Orientation'] ?? 1);
            $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($rot) {
                $r = imagerotate($src, $rot, 0);
                if ($r) {
                    $src = $r;
                }
            }
        }
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w > $maxWidth) {
            $nh = (int)round($h * $maxWidth / $w);
            $dst = imagecreatetruecolor($maxWidth, $nh);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
            $src = $dst;
            $w = $maxWidth;
            $h = $nh;
        }
        $dir = SITE_ROOT . '/' . self::IMG_DIR;
        if (!is_dir($dir) || !is_writable($dir)) {
            throw new RuntimeException('La cartella assets/img non è scrivibile.');
        }
        $base = slugify(pathinfo((string)$file['name'], PATHINFO_FILENAME));
        if (function_exists('imagewebp')) {
            $name = self::uniqueName($dir, $base, 'webp');
            imagepalettetotruecolor($src);
            imagealphablending($src, false);
            imagesavealpha($src, true);
            if (!@imagewebp($src, $dir . '/' . $name, 82)) {
                throw new RuntimeException('Conversione in WebP non riuscita.');
            }
        } else {
            $name = self::uniqueName($dir, $base, $type === IMAGETYPE_PNG ? 'png' : 'jpg');
            $type === IMAGETYPE_PNG ? imagepng($src, $dir . '/' . $name, 7) : imagejpeg($src, $dir . '/' . $name, 85);
        }
        @chmod($dir . '/' . $name, 0644);
        return ['name' => $name, 'path' => self::IMG_DIR . '/' . $name, 'w' => $w, 'h' => $h, 'size' => (int)filesize($dir . '/' . $name)];
    }

    public static function uploadDoc(array $file): array
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Caricamento non riuscito.');
        }
        if ($file['size'] > 25 * 1048576) {
            throw new RuntimeException('PDF troppo grande (massimo 25 MB).');
        }
        $head = (string)file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') {
            throw new RuntimeException('Il file non è un PDF valido.');
        }
        $dir = SITE_ROOT . '/' . self::DOC_DIR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            throw new RuntimeException('La cartella assets/docs non è scrivibile.');
        }
        $name = self::uniqueName($dir, slugify(pathinfo((string)$file['name'], PATHINFO_FILENAME)), 'pdf');
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
            throw new RuntimeException('Impossibile salvare il PDF.');
        }
        @chmod($dir . '/' . $name, 0644);
        return ['name' => $name, 'path' => self::DOC_DIR . '/' . $name, 'size' => (int)filesize($dir . '/' . $name)];
    }

    public static function delete(string $name, string $kind = 'img'): void
    {
        if (!self::validName($name)) {
            throw new InvalidArgumentException('Nome file non valido.');
        }
        if (in_array($name, self::PROTECTED, true)) {
            throw new RuntimeException('Questo file è usato dal sito (logo) e non può essere eliminato.');
        }
        $use = self::usage()[$name] ?? [];
        if ($use) {
            throw new RuntimeException('Il file è usato in ' . count($use) . ' pagina/e e non può essere eliminato: sostituiscilo prima nelle pagine.');
        }
        $f = SITE_ROOT . '/' . ($kind === 'doc' ? self::DOC_DIR : self::IMG_DIR) . '/' . $name;
        if (!is_file($f) || !@unlink($f)) {
            throw new RuntimeException('Impossibile eliminare il file.');
        }
    }
}
