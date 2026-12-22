<?php
declare(strict_types=1);

const SLUGS = [
    'nl' => ['home' => '', '26' => 'rivierhuis', '28' => 'vissershuis', 'book' => 'prijzen-boeken', 'area' => 'omgeving', 'vezelay' => 'vezelay', 'stories' => 'verhalen', 'practical' => 'praktisch', 'faq' => 'vragen', 'contact' => 'contact', 'terms' => 'voorwaarden', 'privacy' => 'privacy'],
    'en' => ['home' => '', '26' => 'riverhouse', '28' => 'fisherhouse', 'book' => 'prices-booking', 'area' => 'surroundings', 'vezelay' => 'vezelay', 'stories' => 'stories', 'practical' => 'practical', 'faq' => 'questions', 'contact' => 'contact', 'terms' => 'terms', 'privacy' => 'privacy'],
    'de' => ['home' => '', '26' => 'flusshaus', '28' => 'fischerhaus', 'book' => 'preise-buchen', 'area' => 'umgebung', 'vezelay' => 'vezelay', 'stories' => 'geschichten', 'practical' => 'praktisches', 'faq' => 'fragen', 'contact' => 'kontakt', 'terms' => 'bedingungen', 'privacy' => 'datenschutz'],
    'fr' => ['home' => '', '26' => 'maison-riviere', '28' => 'maison-pecheur', 'book' => 'prix-reserver', 'area' => 'alentours', 'vezelay' => 'vezelay', 'stories' => 'histoires', 'practical' => 'pratique', 'faq' => 'questions', 'contact' => 'contact', 'terms' => 'conditions', 'privacy' => 'confidentialite'],
];
const MONTHS = [
    'nl' => ['januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
    'de' => ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'],
    'fr' => ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'],
];

/** Leest "@sleutel" gevolgd door tekst. */
function read_texts(string $file): array {
    $out = [];
    foreach (preg_split('/^@/m', (string)file_get_contents($file), -1, PREG_SPLIT_NO_EMPTY) as $part) {
        [$k, $v] = explode("\n", $part, 2) + [1 => ''];
        if (trim($k) !== '') $out[trim($k)] = trim($v);
    }
    return $out;
}
function lang(?string $set = null): string { static $l = 'nl'; if ($set && isset(LANGS[$set])) $l = $set; return $l; }
function default_texts(string $l): array { static $c = []; return $c[$l] ??= read_texts(ROOT . "/seed/texts.$l.txt"); }
function t(string $k, array $p = [], ?string $l = null): string {
    static $over = [];
    $l ??= lang();
    $over[$l] ??= q('SELECT k,v FROM texts WHERE lang=?', [$l])->fetchAll(PDO::FETCH_KEY_PAIR);
    $s = $over[$l][$k] ?? default_texts($l)[$k] ?? default_texts('nl')[$k] ?? $k;
    // {n|week|weken}: enkelvoud bij 1, anders meervoud
    $s = preg_replace_callback('/\{(\w+)\|([^|{}]*)\|([^|{}]*)\}/', fn($m) => isset($p[$m[1]]) ? ((int)$p[$m[1]] === 1 ? $m[2] : $m[3]) : $m[0], $s);
    foreach ($p as $n => $v) $s = str_replace('{' . $n . '}', (string)$v, $s);
    return $s;
}
function page_url(string $page, ?string $l = null): string { $l ??= lang(); return url("$l/" . SLUGS[$l][$page]); }
function money(int $c, ?string $l = null): string {
    $l ??= lang(); $dec = $c % 100 ? 2 : 0; $n = $c / 100;
    return match ($l) { 'en' => '€' . number_format($n, $dec), 'fr' => number_format($n, $dec, ',', "\u{202f}") . ' €', 'de' => number_format($n, $dec, ',', '.') . ' €', default => '€ ' . number_format($n, $dec, ',', '.') };
}
function fmt_date(string $d, bool $year = true, ?string $l = null): string {
    $l ??= lang(); $x = new DateTimeImmutable($d); $day = $x->format('j'); $m = MONTHS[$l][(int)$x->format('n') - 1];
    if ($l === 'de') $day .= '.'; if ($l === 'fr' && $day === '1') $day = '1er';
    return "$day $m" . ($year ? $x->format(' Y') : '');
}
function month_name(string $d): string { return MONTHS[lang()][(int)substr($d, 5, 2) - 1]; }
function house_name(string $h, ?string $l = null): string { return t("house.$h.name", [], $l); }
const MONTHS_SHORT = [
    'nl' => ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'],
    'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    'de' => ['Jan.', 'Feb.', 'März', 'Apr.', 'Mai', 'Juni', 'Juli', 'Aug.', 'Sept.', 'Okt.', 'Nov.', 'Dez.'],
    'fr' => ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
];
/** "30 jan - 6 feb" */
function week_label(string $a, string $b, bool $year = false): string {
    $f = function (string $d) { $x = new DateTimeImmutable($d); $j = $x->format('j'); return (lang() === 'fr' && $j === '1' ? '1er' : $j) . (lang() === 'de' ? '. ' : ' ') . MONTHS_SHORT[lang()][(int)$x->format('n') - 1]; };
    [$ya, $yb] = [substr($a, 0, 4), substr($b, 0, 4)];
    return $f($a) . ($year && $ya !== $yb ? " $ya" : '') . ' - ' . $f($b) . ($year ? " $yb" : '');
}
/** Bedragen uit de instellingen, voor gebruik in teksten. */
function price_vars(): array {
    $v = [];
    foreach (['cleaning', 'tax', 'extra_adult', 'extra_child', 'dog', 'sheets_single', 'sheets_double', 'kitchen', 'towels', 'kwh', 'borg', 'borg_heating', 'solo_price', 'wood'] as $k) $v[$k] = money((int)setting($k));
    $v['kwh2'] = money(2 * (int)setting('kwh'));
    return $v + ['down_pct' => setting('down_pct'), 'max_people' => setting('max_people'), 'hours' => setting('hold_hours'), 'kwh_free' => setting('kwh_free'), 'rest_weeks' => setting('rest_weeks'), 'pay_days' => setting('pay_days'), 'email' => setting('email')];
}
function quote_html(array $x): string {
    $h = '<table class="quote"><tbody>';
    foreach ($x['lines'] as $l) $h .= '<tr><th scope="row">' . e(t('line.' . $l['k'], ['n' => $l['n']])) . '</th><td>' . e(money($l['cents'])) . '</td></tr>';
    return $h . '</tbody><tfoot><tr class="total"><th scope="row">' . e(t('quote.total')) . '</th><td>' . e(money($x['total'])) . '</td></tr>' . implode('', array_map(fn($r) => '<tr><th scope="row">' . e(t("quote.$r[0]")) . '</th><td>' . e(money($r[1])) . '</td></tr>', [['borg', $x['borg']], ['grand', $x['total'] + $x['borg']], ['down', $x['down']]])) . '</tfoot></table>';
}
/** Laagste en hoogste weekprijs, alles of per seizoen (lente, zomer, herfst, winter). */
function price_range(?array $months = null): ?array {
    $c = []; foreach (weeks() as $w) if (!$months || in_array((int)substr($w['start'], 5, 2), $months, true)) $c[] = (int)$w['cents'];
    return $c ? [min($c), max($c)] : null;
}
function plate(string $h, string $class = ''): string { return "<span class=\"plate $class\" aria-hidden=\"true\">" . e($h) . '</span>'; }

const FAQ_CATS = ['boek', 'komst', 'huis', 'bed', 'gezin', 'warm', 'water', 'reis'];
/** Goedkoopste vrije week met de totaalprijs voor twee volwassenen, als rekenvoorbeeld. */
function example_week(): ?array {
    static $x = false; if ($x !== false) return $x;
    $x = null; $best = PHP_INT_MAX;
    foreach (weeks() as $w) foreach ($w['free'] as $h => $ok) if ($ok && $w['cents'] < $best) { $best = (int)$w['cents']; $x = $w + ['house' => (string)$h]; }
    if ($x) { $x['quote'] = quote($x['house'], $x['start'], 1, ['adults' => 2]); if (isset($x['quote']['error'])) $x = null; }
    return $x;
}
/** Vragen per rubriek in de taal van de bezoeker, met actuele bedragen. */
function faq_items(): array {
    $r = price_range(); $x = example_week(); $v = ['cancel' => t('terms.cancel')] + price_vars() + ($r ? ['low' => money($r[0]), 'high' => money($r[1])] : []) + ($x ? ['example' => money($x['quote']['total'])] : []);
    $out = array_fill_keys(FAQ_CATS, []);
    foreach (rows('SELECT id,data FROM faq ORDER BY sort,id') as $row) {
        $d = json_decode($row['data'], true); $q = ($d[lang()]['q'] ?? '') !== '' ? $d[lang()] : $d['nl'];
        foreach ($v as $k => $s) $q = str_replace('{' . $k . '}', (string)$s, $q);
        if (preg_match('/\{\w+\}/', $q['q'] . $q['a'])) continue; // bedrag niet bekend, bijvoorbeeld als er geen weken online staan
        $c = in_array($d['cat'] ?? '', FAQ_CATS, true) ? $d['cat'] : 'huis';
        $out[$c][] = ['id' => (int)$row['id'], 'q' => $q['q'], 'a' => $q['a']];
    }
    return array_filter($out);
}
/** Regels "a | b | c" uit een tekst. */
function table_rows(string $s, int $n): array { return array_map(fn($l) => array_slice(array_pad(array_map('trim', explode('|', $l)), $n, ''), 0, $n), array_values(array_filter(preg_split('/\R/', $s), fn($l) => trim($l, " |\t") !== ''))); }
