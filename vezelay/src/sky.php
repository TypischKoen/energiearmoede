<?php
declare(strict_types=1);

/** De lucht boven Saint-Père: zon, maan en bijzondere dagen. Alleen voor de sfeer op de site, nergens voor nodig. */
const SKY_AT = [47.4618, 3.7639];

/** Het moment waarop de bezoeker kijkt. Met ?nu=2027-06-24T13:45 kun je vooruitkijken. */
function sky_now(): int {
    $s = $_GET['nu'] ?? '';
    if (is_string($s) && preg_match('/^20\d\d-\d\d-\d\d(T\d\d:\d\d)?$/', $s) && ($t = strtotime($s . (strlen($s) > 10 ? '' : 'T12:00')))) return $t;
    return time();
}
/** 0 is nieuwe maan, 0.5 volle maan. Klopt op ongeveer een halve dag. */
function moon_phase(int $ts): float { $p = fmod(($ts - 947182440) / 86400 / 29.530588853, 1); return $p < 0 ? $p + 1 : $p; }
/** @return array{part:string,rise:int,set:int,noon:int,moon:float,full:bool,cold:bool,meteors:bool,sun:bool,day:?string} */
function sky(?int $ts = null): array {
    $ts ??= sky_now(); $i = date_sun_info(strtotime(date('Y-m-d', $ts) . 'T12:00'), ...SKY_AT); $md = date('m-d', $ts); $m = moon_phase($ts);
    $part = $ts < $i['civil_twilight_begin'] || $ts > $i['civil_twilight_end'] ? 'night' : ($ts < $i['sunrise'] || $ts > $i['sunset'] ? 'dusk' : ($ts < $i['sunrise'] + 2400 || $ts > $i['sunset'] - 2400 ? 'gold' : 'day'));
    $day = match (true) { $md >= '06-18' && $md <= '06-28' => 'light', $md === '07-22' => 'mary', $md >= '08-11' && $md <= '08-13' => 'stars', $md >= '12-22' && $md <= '12-26' => 'turn', default => null };
    return ['part' => $part, 'rise' => $i['sunrise'], 'set' => $i['sunset'], 'noon' => $i['transit'], 'moon' => $m, 'full' => abs($m - .5) < .5 / 29.53, 'cold' => $md >= '11-01' || $md < '04-01', 'meteors' => $md >= '08-10' && $md <= '08-14' || $md >= '12-13' && $md <= '12-15', 'sun' => $md >= '06-15' && $md <= '06-30', 'day' => $day];
}
function sky_time(int $ts): string { return date(lang() === 'fr' ? 'G\hi' : 'G:i', $ts); }
/** Zinnetje onderaan elke pagina. */
function sky_line(?int $ts = null): string {
    $ts ??= sky_now(); $s = sky($ts); $o = [];
    if ($ts > $s['set']) $o[] = t('sky.dark', ['rise' => sky_time(sky($ts + 86400)['rise'])]);
    elseif ($ts < $s['rise']) $o[] = t('sky.early', ['rise' => sky_time($s['rise'])]);
    else $o[] = t('sky.set', ['set' => sky_time($s['set'])]);
    if ($s['day']) $o[] = t("sky.$s[day]", ['noon' => sky_time($s['noon'])]);
    if ($s['full']) $o[] = t('sky.full');
    return implode(' ', $o);
}
/** Laag over de grote foto van de voorpagina, precies even groot als de foto: maan, sterren, verlichte ramen en rook uit de schoorsteen. */
function sky_layer(array $s): string {
    $dark = $s['part'] === 'night'; $lit = $dark || $s['part'] === 'dusk'; if (!$lit && !$s['cold']) return '';
    $o = '<svg xmlns="http://www.w3.org/2000/svg" width="1800" height="810" viewBox="0 0 1800 810"><defs><filter id="b" x="-2" y="-2" width="5" height="5"><feGaussianBlur stdDeviation="9"/></filter><filter id="c" x="-1" y="-1" width="3" height="3"><feGaussianBlur stdDeviation="1.1"/></filter></defs><style>@media(prefers-reduced-motion:reduce){*{animation:none!important}}@keyframes k{50%{opacity:.25}}@keyframes u{0%{opacity:0;transform:translate(0,0) scale(.4)}25%{opacity:.5}100%{opacity:0;transform:translate(46px,-95px) scale(2.3)}}@keyframes m{0%,88%{opacity:0;transform:translate(0,0)}89%{opacity:1}93%,100%{opacity:0;transform:translate(-190px,90px)}}.t{animation:k 5s infinite}.u{animation:u 9s linear infinite;transform-box:fill-box;transform-origin:50% 100%;opacity:0}.m{animation:m 11s infinite;opacity:0}</style>';
    if ($lit) {
        if ($dark) {
            for ($i = 0, $r = 7; $i < 95; $i++) { $r = $r * 16807 % 2147483647; $x = 400 + $r % 1060; $r = $r * 16807 % 2147483647; $y = 6 + $r % ($x > 1210 ? 185 : 250); $z = $i % 9 === 0 ? 1.7 : ($i % 3 ? .75 : 1.1);
                $o .= "<circle cx=\"$x\" cy=\"$y\" r=\"$z\" fill=\"#fff\"" . ($i % 9 === 0 ? ' class="t" style="animation-delay:-' . $i % 5 . 's"' : ' opacity=".75"') . '/>'; }
            foreach ($s['meteors'] ? [[820, 40, 0], [1180, 25, 4], [640, 60, 7.5]] : [[980, 40, 0]] as [$x, $y, $d]) $o .= "<path class=\"m\" d=\"M$x {$y}l62-29\" stroke=\"#fff\" stroke-width=\"1.6\" stroke-linecap=\"round\" style=\"animation-delay:{$d}s" . ($s['meteors'] ? '' : ';animation-duration:41s') . '"/>';
            $p = $s['moon']; $w = $p > .5; if ($w) $p = 1 - $p; $f = (1 - cos(2 * M_PI * $p)) / 2;
            if ($f > .03) { $rx = round(abs(cos(2 * M_PI * $p)) * 25, 1); $sw = $p > .25 ? 1 : 0; $g = round(.42 * $f, 2);
                $o .= "<circle cx=\"752\" cy=\"150\" r=\"44\" fill=\"#dfe8f2\" opacity=\"$g\" filter=\"url(#b)\"/><g transform=\"translate(752 150) rotate(-14)" . ($w ? ' scale(-1 1)' : '') . "\"><circle r=\"25\" fill=\"#1b2c3f\" opacity=\".45\"/><path d=\"M0-25A25 25 0 0 1 0 25A$rx 25 0 0 $sw 0-25\" fill=\"#f4f1e4\" filter=\"url(#c)\"/></g>"
                    . "<g fill=\"#dbe5ee\" opacity=\"" . round($f * .3, 2) . "\"><g filter=\"url(#b)\"><ellipse cx=\"905\" cy=\"690\" rx=\"22\" ry=\"60\" opacity=\".18\"/></g><g filter=\"url(#c)\">" . implode('', array_map(fn($k) => '<ellipse class="t" style="animation-delay:-' . $k % 5 . 's" cx="' . (905 + ($k * 37 % 25) - 12) . '" cy="' . (632 + $k * 11) . '" rx="' . (7 + $k * 5 % 13 + $k) . '" ry="1.3"/>', range(0, 12))) . "</g></g>"; }
        }
        $o .= '<g filter="url(#b)" fill="#ffb84d"><ellipse cx="636" cy="309" rx="58" ry="13" opacity=".6"/><rect x="516" y="450" width="34" height="42" opacity=".8"/><rect x="972" y="462" width="44" height="34" opacity=".75"/><rect x="960" y="560" width="50" height="10" opacity=".35"/></g>'
            . '<g fill="#ffd98a"><g filter="url(#c)"><path d="M523 458h21v26h-21zM995 467h12v19h-12zM978 473h7v23h-7z"/><path d="M588 312h100v4H588zM610 293h5v13h-5zM651 290h5v12h-5z" opacity=".75"/></g></g><path d="M533 458v26M523 470h21M1001 467v19" stroke="#5a3a18" stroke-width="1.5"/>';
    }
    if ($s['cold']) foreach ([0, 2.2, 4.4, 6.6] as $d) $o .= '<ellipse class="u" cx="509" cy="292" rx="9" ry="12" fill="' . ($lit ? '#9fb0bd' : '#fff') . "\" filter=\"url(#b)\" style=\"animation-delay:-{$d}s\"/>";
    return '<img class="sky" src="data:image/svg+xml;base64,' . base64_encode($o . '</svg>') . '" width="1800" height="810" alt="">';
}
/** Het middenschip van de basiliek. In juni ligt het lichtpad er vanzelf, anders pas als je de foto aanraakt. */
function nave_pic(string $sizes): string {
    $u = e(asset('img/lichtpad.svg'));
    return '<span class="sun" data-light="' . $u . '">' . pic('schip', t('vez.title'), $sizes) . (sky()['sun'] ? "<img src=\"$u\" width=\"1200\" height=\"1472\" alt=\"\" loading=\"lazy\">" : '') . '</span>';
}
