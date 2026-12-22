<?php
declare(strict_types=1);
date_default_timezone_set('Europe/Amsterdam');
const ROOT = __DIR__ . '/..';
const LANGS = ['nl' => 'Nederlands', 'en' => 'English', 'de' => 'Deutsch', 'fr' => 'Français'];
const HOUSES = ['26' => 'r', '28' => 'v'];
foreach (['db', 'i18n', 'pricing', 'bookings', 'contract', 'payments', 'channels', 'mail', 'auth', 'photos', 'auto', 'mailview', 'seo', 'sky'] as $f) require __DIR__ . "/$f.php";

function e(string|int|null $s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

/** Pad waaronder de site draait, bijv. "" of "/nieuw". */
function base(): string {
    static $b = null;
    if ($b !== null) return $b;
    $dir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    if (str_ends_with($dir, '/public') && !str_starts_with($uri, $dir)) $dir = substr($dir, 0, -7);
    return $b = $dir;
}
function url(string $path = ''): string { return base() . '/' . ltrim($path, '/'); }
function asset(string $p): string { $f = ROOT . "/public/assets/$p"; return url("assets/$p") . '?v=' . (is_file($f) ? filemtime($f) : 0); }
/** Volledig adres. Komt uit de instellingen, nooit uit de Host-header: die kan een bezoeker vervalsen. */
function abs_url(string $path = ''): string { return rtrim(setting('site_url'), '/') . '/' . ltrim($path, '/'); }

function valid_date(string $d): bool { $x = DateTimeImmutable::createFromFormat('!Y-m-d', $d); return $x && $x->format('Y-m-d') === $d; }
function add_days(string $d, int $n): string { return (new DateTimeImmutable($d))->modify("$n days")->format('Y-m-d'); }
function nights(string $a, string $b): int { return (int)(new DateTimeImmutable($a))->diff(new DateTimeImmutable($b))->format('%r%a'); }
function today(): string { return date('Y-m-d'); }

/** Tekst met [linktekst](https://adres) of [linktekst](page:practical#shop) voor een pagina van de site zelf. */
function inline(string $s): string {
    $s = preg_replace('~\[([^\]]+)\]\((https://[^\s()]+)\)~', '<a href="$2" rel="noopener">$1</a>', e($s));
    $s = preg_replace('~\*\*([^*]+)\*\*~', '<strong>$1</strong>', $s);
    return preg_replace_callback('~\[([^\]]+)\]\(page:(\w+)(#[\w-]+)?\)~', fn($m) => isset(TIP_PAGES[$m[2]]) ? '<a href="' . e(tip_url($m[2])) . "\">$m[1]</a>" : (isset(SLUGS['nl'][$m[2]]) ? '<a href="' . e(page_url($m[2]) . ($m[3] ?? '')) . "\">$m[1]</a>" : $m[1]), $s);
}
/** Eenvoudige opmaak: lege regel = alinea, "- " = lijst, "## " = kop. Alles wordt eerst ontsnapt. */
function rich(string $s): string {
    $out = '';
    foreach (preg_split('/\R\s*\R/', trim($s)) as $block) {
        $lines = preg_split('/\R/', $block);
        if (str_starts_with($lines[0], '## ')) { $out .= '<h3>' . e(substr(array_shift($lines), 3)) . '</h3>'; if (!$lines) continue; }
        if ($lines && !array_filter($lines, fn($l) => !str_starts_with($l, '- ')))
            $out .= '<ul>' . implode('', array_map(fn($l) => '<li>' . inline(substr($l, 2)) . '</li>', $lines)) . '</ul>';
        else $out .= '<p>' . implode('<br>', array_map('inline', $lines)) . '</p>';
    }
    return $out;
}
function redirect(string $to, int $code = 303): never { header("Location: $to", true, $code); exit; }
function rate_ok(string $what, int $max, int $seconds): bool {
    $k = $what . ':' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . setting('secret'));
    q('DELETE FROM rate WHERE ts < ?', [time() - 86400]);
    if ((int)val('SELECT COUNT(*) FROM rate WHERE k=? AND ts>?', [$k, time() - $seconds]) >= $max) return false;
    q('INSERT INTO rate(k,ts) VALUES(?,?)', [$k, time()]);
    return true;
}
