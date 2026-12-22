<?php
declare(strict_types=1);

/** De opmaak van de mails. Tabellen en losse stijlen, want veel mailprogramma's kennen niets anders. Zonder foto's blijft alles leesbaar. */
const MAIL_SERIF = "font-family:Garamond26,'EB Garamond',Garamond,Georgia,'Times New Roman',serif;";
const MAIL_SANS = "font-family:Ysabeau,'Gill Sans','Trebuchet MS',Arial,sans-serif;";
/** Grote foto per mail: voor huis 26 en 28. Mails met slecht nieuws hebben er geen. */
const MAIL_HERO = ['requested' => ['r-rivierzijde', 'v-achtertuin'], 'accepted' => ['r-terras', 'v-eetkamer'], 'complete' => ['r-uitzicht', 'v-rivier'], 'rest' => ['pad', 'pad'], 'arrive' => ['luchtfoto', 'luchtfoto'], 'story.1' => ['nb-grot', 'nb-grot'], 'story.2' => ['nb-dorp', 'nb-dorp'], 'story.3' => ['nb-arthur', 'nb-arthur'], 'story.4' => ['nb-hout', 'nb-hout'], 'story.5' => ['nb-magdalena', 'nb-magdalena'], 'after' => ['ochtend', 'ochtend']];
const MAIL_FUN = ['paid' => ['kano', 'koor', 'wijngaard'], 'complete' => ['bospad', 'dammen', 'r-tafel']];

/** De nieuwsbrieven staan in de teksten als story.1 tot en met story.5. */
function is_story(string $key): bool { return str_starts_with($key, 'story.'); }
function mail_img(string $f): string { return abs_url("assets/mail/$f.jpg"); }
function mail_hero(string $key, array $b): ?string {
    if ($key === 'paid') { $m = (int)substr($b['start'], 5, 2); return $m >= 3 && $m <= 5 ? 'lente' : ($m >= 6 && $m <= 8 ? 'zomer' : ($m >= 9 && $m <= 11 ? 'rivier-herfst' : 'winter')); }
    return MAIL_HERO[$key][$b['house'] === '28' ? 1 : 0] ?? null;
}
function mail_button(string $url, string $label): string {
    return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:26px 0"><tr><td bgcolor="#5B2E31" style="background:#5B2E31"><a href="' . e($url) . '" style="display:inline-block;padding:16px 30px;color:#ffffff;text-decoration:none;font-size:18px;font-weight:bold;' . MAIL_SANS . '">' . e($label) . '</a></td></tr></table>';
}
/** Een verhaal kan foto's hebben ("foto: naam | onderschrift | link", zonder link opent de foto groot) en tussenkoppen ("## Kop"). In de platte tekst vallen die weg. */
const MAIL_FIG = '/^foto: *([\w-]+) *(?:\| *([^|]*?) *)?(?:\| *(https?:\/\/\S+))?$/';
function mail_plain(string $s): string { return trim(preg_replace(['/^foto: *[\w-]+ *(\|.*)?\R+/m', '/^## +/m'], '', $s . "\n")); }
function mail_figure(string $f, string $x, string $u = ''): string {
    if (!is_file(ROOT . "/public/assets/mail/$f.jpg")) return '';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 28px"><tr><td><a href="' . e($u ?: mail_img($f)) . '"><img src="' . e(mail_img($f)) . '" width="520" alt="' . e($x) . '" style="display:block;width:100%;height:auto;border:0"></a>' . ($x !== '' ? '<span style="display:block;padding:8px 0 0;font-size:15px;line-height:1.4;color:#56625F">' . e($x) . '</span>' : '') . '</td></tr></table>';
}
/** Gewone tekst naar opgemaakte alinea's. Een regel met alleen een link wordt een knop. */
function mail_blocks(string $s, array $own = [], string $label = ''): string {
    $o = ''; $p = fn(string $x) => '<p style="margin:0 0 18px">' . $x . '</p>';
    foreach (preg_split('/\R\s*\R/', trim($s)) as $block) {
        if (isset($own[$block])) { $o .= $own[$block]; continue; }
        if (preg_match(MAIL_FIG, trim($block), $m)) { $o .= mail_figure($m[1], $m[2] ?? '', $m[3] ?? ''); continue; }
        if (preg_match('/^## +(.+)$/', trim($block), $m)) { $o .= '<h2 style="margin:36px 0 14px;font-weight:normal;font-size:27px;line-height:1.2;' . MAIL_SERIF . '">' . e($m[1]) . '</h2>'; continue; }
        $text = [];
        foreach (preg_split('/\R/', trim($block)) as $line) {
            if (!preg_match('#^https?://\S+$#', $line)) { $text[] = $line; continue; }
            $lead = $text ? end($text) : ''; $l = $label;
            if (str_ends_with($lead, ':') && mb_strlen($lead) <= 40) { $l = trim(rtrim(array_pop($text), ':')); }
            if ($text) $o .= $p(implode('<br>', array_map('e', $text))); $text = [];
            $o .= mail_button($line, $l ?: $line);
        }
        if ($text) $o .= $p(implode('<br>', array_map('e', $text)));
    }
    return $o;
}
function mail_quote(array $b, string $l): string {
    $tr = fn(string $k, string $v, string $s = '') => '<tr><td style="padding:7px 0;' . $s . '">' . e($k) . '</td><td align="right" style="padding:7px 0;white-space:nowrap;' . $s . '">' . e($v) . '</td></tr>'; $o = '';
    foreach (json_decode($b['quote'], true) as $x) $o .= $tr(t('line.' . $x['k'], ['n' => $x['n']], $l), money($x['cents'], $l));
    $o .= $tr(t('quote.total', [], $l), money((int)$b['total'], $l), 'border-top:1px solid #1C2422;font-size:21px;' . MAIL_SERIF) . $tr(t('quote.borg', [], $l), money((int)$b['borg'], $l)) . $tr(t('quote.grand', [], $l), money(grand($b), $l));
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:6px 0 26px;font-size:16px;line-height:1.35;' . MAIL_SANS . '">' . $o . '</table>';
}
/** Aankomst en vertrek naast elkaar, met de nachtjes die het nog duurt. */
function mail_dates(array $b, string $key, string $l): string {
    $cell = fn(string $h, string $d, string $u) => '<td width="50%" valign="top" style="padding:20px 10px 20px 24px"><span style="font-size:15px;color:#56625F;' . MAIL_SANS . '">' . e($h) . '</span><br><span style="font-size:22px;line-height:1.3;' . MAIL_SERIF . '">' . e($d) . '</span><br><span style="font-size:15px;color:#56625F;' . MAIL_SANS . '">' . e($u) . '</span></td>';
    $n = (int)round((strtotime($b['start']) - strtotime(today())) / 86400);
    $wait = in_array($key, ['paid', 'complete', 'arrive'], true) && $n > 0 ? '<tr><td colspan="2" align="center" bgcolor="#1F3A36" style="background:#1F3A36;color:#ffffff;padding:13px 20px;font-size:21px;' . MAIL_SERIF . '">' . e(t('mail.sleeps', ['n' => $n], $l)) . '</td></tr>' : '';
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#E6ECE9" style="background:#E6ECE9;margin:0 0 28px"><tr>' . $cell(t('mail.in', [], $l), fmt_date($b['start'], true, $l), t('mail.in.time', [], $l)) . $cell(t('mail.out', [], $l), fmt_date($b['end'], true, $l), t('mail.out.time', [], $l)) . '</tr>' . $wait . '</table>';
}
/** Drie dingen om naar uit te kijken, met foto en link naar de site. */
function mail_fun(string $key, string $l): string {
    if (!isset(MAIL_FUN[$key])) return ''; $o = '';
    foreach (preg_split('/\R/', t("mail.fun.$key", [], $l)) as $i => $line) {
        [$h, $x, $page] = array_map('trim', explode('|', $line)) + ['', '', '']; $f = MAIL_FUN[$key][$i] ?? null; if (!$f || $h === '') continue;
        $u = e(abs_url($l . '/' . (SLUGS[$l][$page] ?? '')));
        $o .= '<tr><td width="150" valign="top" style="padding:0 0 18px"><a href="' . $u . '"><img src="' . e(mail_img("k-$f")) . '" width="150" height="120" alt="" style="display:block;border:0;width:150px;height:120px"></a></td><td valign="middle" style="padding:0 0 18px 20px"><a href="' . $u . '" style="color:#1C2422;text-decoration:underline;text-decoration-color:#CDBB97;font-size:22px;line-height:1.25;' . MAIL_SERIF . '">' . e($h) . '</a><br><span style="font-size:16px;line-height:1.45;color:#56625F;' . MAIL_SANS . '">' . e($x) . '</span></td></tr>';
    }
    return '<h2 style="margin:36px 0 20px;font-weight:normal;font-size:27px;line-height:1.2;' . MAIL_SERIF . '">' . e(t('mail.fun.title', [], $l)) . '</h2><table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $o . '</table>';
}
function mail_contract(string $c, string $l): string {
    $x = strtr(rich($c), ['<h3>' => '<h3 style="margin:22px 0 6px;font-weight:normal;font-size:20px;' . MAIL_SERIF . '">', '<p>' => '<p style="margin:0 0 12px">', '<ul>' => '<ul style="margin:0 0 12px;padding-left:20px">', '<li>' => '<li style="margin:0 0 5px">']);
    return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:14px 0 26px;table-layout:fixed"><tr><td style="border:1px solid #C9D2CE;padding:26px 24px;word-break:break-word;overflow-wrap:anywhere;font-size:15px;line-height:1.55;' . MAIL_SANS . '"><h2 style="margin:0 0 14px;font-weight:normal;font-size:25px;' . MAIL_SERIF . '">' . e(t('contract.title', [], $l)) . '</h2>' . $x . '</td></tr></table>';
}
/** Het vel om de mail heen: naam bovenaan, foto, kop, tekst en adres. */
function mail_shell(string $l, string $head, string $inner, ?string $hero = null, string $alt = '', string $plate = '', string $pre = '', string $to = ''): string {
    $font = fn(string $n, string $f, string $w) => "@font-face{font-family:$n;src:url(" . abs_url("assets/fonts/$f.woff2") . ") format('woff2');font-weight:$w}";
    $home = e(abs_url($l . '/')); $mail = e(setting('email')); $tel = setting('phone');
    return '<!doctype html><html lang="' . $l . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>' . e($head) . '</title><style>' . $font('Garamond26', 'garamond', '400 800') . $font('Ysabeau', 'ysabeau', '100 900') . '@media(max-width:520px){.r{padding-left:22px!important;padding-right:22px!important}.h{font-size:33px!important}}</style></head>'
        . '<body style="margin:0;padding:0;background:#E6ECE9;color:#1C2422"><div style="display:none;max-height:0;overflow:hidden">' . e($pre) . '</div><table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#E6ECE9" style="background:#E6ECE9"><tr><td align="center"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#ffffff" style="max-width:600px;background:#ffffff">'
        . '<tr><td class="r" bgcolor="#1F3A36" style="background:#1F3A36;padding:18px 40px"><a href="' . $home . '" style="color:#ffffff;text-decoration:none;font-size:20px;' . MAIL_SERIF . '">' . e(t('site.name', [], $l)) . '</a></td></tr>'
        . ($hero ? '<tr><td><a href="' . e($to ?: abs_url($l . '/')) . '"><img src="' . e(mail_img($hero)) . '" width="600" alt="' . e($alt) . '" style="display:block;width:100%;height:auto;border:0;background:#1F3A36;color:#ffffff"></a></td></tr>' : '')
        . '<tr><td class="r" style="padding:36px 40px 22px;font-size:18px;line-height:1.6;color:#1C2422;' . MAIL_SANS . '">' . ($plate !== '' ? '<p style="margin:0 0 6px;font-size:21px;color:#5B2E31;' . MAIL_SERIF . '">' . e($plate) . '</p>' : '') . '<h1 class="h" style="margin:0 0 24px;font-weight:normal;font-size:42px;line-height:1.08;letter-spacing:-.01em;' . MAIL_SERIF . '">' . e($head) . '</h1>' . $inner . '</td></tr>'
        . '<tr><td class="r" bgcolor="#1F3A36" style="background:#1F3A36;padding:30px 40px;color:#ffffff;font-size:16px;line-height:1.7;' . MAIL_SANS . '"><span style="font-size:22px;line-height:1.35;' . MAIL_SERIF . '">26 &amp; 28, Rue du Colombier<br>89450 Saint-Père, France</span><br><br><a href="tel:' . e(preg_replace('/[^+\d]/', '', $tel)) . '" style="color:#ffffff">' . e($tel) . '</a><br><a href="mailto:' . $mail . '" style="color:#ffffff">' . $mail . '</a><br><a href="' . $home . '" style="color:#ffffff">' . e(preg_replace('#^https?://#', '', rtrim(setting('site_url'), '/'))) . '</a></td></tr></table></td></tr></table></body></html>';
}
/** De hele mail voor een gast. $p zijn de waarden voor de tekst. */
function mail_guest_html(array $b, string $key, array $p): string {
    $l = $b['lang']; $Q = "\x02q"; $C = "\x02c"; $m = is_story($key) ? $key : "mail.$key"; $body = t("$m.body", ['quote' => $Q, 'contract' => $C] + $p, $l);
    $hero = mail_hero($key, $b); $good = $hero !== null; $first = preg_split('/\R\s*\R/', $body)[1] ?? '';
    $own = [$Q => mail_quote($b, $l), $C => $b['contract'] !== '' ? mail_contract($b['contract'], $l) : ''];
    // Aanhef eerst, dan de data, dan de rest
    [$hi, $rest] = explode("\n\n", $body, 2) + [1 => ''];
    $dates = $good && $key !== 'after' && !is_story($key) ? mail_dates($b, $key, $l) : '';
    $off = is_story($key) ? '<p style="margin:0 0 18px;font-size:15px"><a href="' . e($p['link'] . '#verhalen') . '" style="color:#56625F">' . e(t('story.off.link', [], $l)) . '</a></p>' : '';
    return mail_shell($l, t("$m.head", $p, $l), $dates . mail_blocks($hi) . mail_blocks($rest, $own, t($key === 'after' ? 'mail.btn.review' : 'mail.btn', [], $l)) . '<p style="margin:26px 0 18px">' . nl2br(e(t('mail.sign', $p, $l))) . '</p>' . $off . mail_fun($key, $l), $hero, t('mail.photo', [], $l), $b['house'] . ' ' . house_name($b['house'], $l), $first, is_story($key) ? mail_img((string)$hero) : ($key === 'after' ? '' : (string)$p['link']));
}
/** Mail aan Koert: zelfde vel, zonder foto. */
function mail_owner_html(string $subject, string $body): string { return mail_shell('nl', $subject, mail_blocks($body, [], 'Open deze boeking')); }
