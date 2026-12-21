<?php
declare(strict_types=1);

function photos(string $house): array {
    return array_map(function ($p) { $a = json_decode($p['alt'], true) ?: []; $p['alt_all'] = $a; $p['alt'] = ($a[lang()] ?? '') ?: ($a['nl'] ?? ''); return $p; }, rows('SELECT * FROM photos WHERE house=? ORDER BY sort,id', [$house]));
}
/** <img> met twee formaten. */
function img(string $file, string $alt, string $sizes = '100vw', bool $eager = false, int $w = 1800, int $h = 1200): string {
    $v = is_file(ROOT . "/public/$file-1800.webp") ? '?v=' . filemtime(ROOT . "/public/$file-1800.webp") : '';
    return '<img src="' . e(url("$file-1800.webp$v")) . '" srcset="' . e(url("$file-720.webp$v")) . ' 720w, ' . e(url("$file-1800.webp$v")) . " {$w}w\" sizes=\"$sizes\" width=\"$w\" height=\"$h\" alt=\"" . e($alt) . '"' . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
}
/** Slaat een upload op als webp, zonder locatie- of cameragegevens. */
function save_photo(string $tmp, string $house): ?string {
    $i = @getimagesize($tmp);
    if (!$i || !in_array($i[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return 'Alleen jpg, png of webp.';
    if ($i[0] * $i[1] > 40_000_000) return 'Deze foto is te groot (max. 40 megapixel).';
    @ini_set('memory_limit', '512M');
    $im = imagecreatefromstring((string)file_get_contents($tmp));
    if (!$im) return 'Deze foto kan niet gelezen worden.';
    if ($i[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (@exif_read_data($tmp) ?: [])['Orientation'] ?? 1;
        if ($r = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0) $im = imagerotate($im, $r, 0);
    }
    imagepalettetotruecolor($im);
    $name = 'uploads/' . bin2hex(random_bytes(8)); $w = $h = 0;
    foreach ([720, 1800] as $max) {
        $w = min($max, imagesx($im)); $c = imagescale($im, $w); $h = imagesy($c);
        if (!imagewebp($c, ROOT . "/public/$name-$max.webp", 80)) return 'Opslaan mislukt. Is de map uploads schrijfbaar?';
    }
    q('INSERT INTO photos(house,file,w,h,sort) VALUES(?,?,?,?,(SELECT COALESCE(MAX(sort),0)+1 FROM photos))', [$house, $name, $w, $h]);
    return null;
}
