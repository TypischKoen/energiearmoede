<?php
declare(strict_types=1);

/** Vaste derde foto per huis op de voorpagina. De eerste twee bepaal je met de volgorde in het beheer. */
const HOME_PHOTO = ['26' => 'assets/img/r-vide', '28' => 'assets/img/v-achtertuin'];

function photos(string $house): array {
    return array_map(function ($p) { $a = json_decode($p['alt'], true) ?: []; $p['alt_all'] = $a; $p['alt'] = ($a[lang()] ?? '') ?: ($a['nl'] ?? ''); return $p; }, rows('SELECT * FROM photos WHERE house=? ORDER BY sort,id', [$house]));
}
/** <img> in de formaten die er zijn. */
function img(string $file, string $alt, string $sizes = '100vw', bool $eager = false, int $w = 1800, int $h = 1200): string {
    $set = []; $src = '';
    foreach ([720 => 720, 1200 => 1200, 1800 => $w, 2800 => 2800] as $n => $real) {
        $f = ROOT . "/public/$file-$n.webp"; if (!is_file($f)) continue;
        $u = e(url("$file-$n.webp") . '?v=' . filemtime($f)); $set[] = "$u {$real}w"; if ($n === 1800) $src = $u;
    }
    return "<img src=\"$src\" srcset=\"" . implode(', ', $set) . "\" sizes=\"$sizes\" width=\"$w\" height=\"$h\" alt=\"" . e($alt) . '"' . ($eager ? ' fetchpriority="high"' : ' loading="lazy"') . '>';
}
/** Vaste foto uit assets/img, met de echte maten. */
function pic(string $name, string $alt, string $sizes = '100vw', bool $eager = false): string {
    [$w, $h] = getimagesize(ROOT . "/public/assets/img/$name-1800.webp");
    return img("assets/img/$name", $alt, $sizes, $eager, $w, $h);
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
    foreach ([720, 1200, 1800] as $max) {
        $w = min($max, imagesx($im)); $c = imagescale($im, $w); $h = imagesy($c);
        if (!imagewebp($c, ROOT . "/public/$name-$max.webp", 80)) return 'Opslaan mislukt. Is de map uploads schrijfbaar?';
    }
    q('INSERT INTO photos(house,file,w,h,sort) VALUES(?,?,?,?,(SELECT COALESCE(MAX(sort),0)+1 FROM photos))', [$house, $name, $w, $h]);
    return null;
}
