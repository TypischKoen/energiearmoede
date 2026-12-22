<?php
declare(strict_types=1);
// Beheer. $seg en $method komen uit public/index.php
session(); lang('nl');
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
const ST = ['requested' => 'Aangevraagd', 'accepted' => 'Goedgekeurd, wacht op aanbetaling', 'paid' => 'Vast', 'declined' => 'Afgewezen', 'expired' => 'Verlopen', 'cancelled' => 'Geannuleerd'];
const NAV = ['' => 'Boekingen', 'agenda' => 'Agenda', 'prijzen' => 'Prijzen', 'teksten' => 'Teksten', 'vragen' => 'Vragen', 'reviews' => 'Reviews', 'fotos' => "Foto's", 'koppelingen' => 'Koppelingen', 'instellingen' => 'Instellingen'];
const GROUPS = ['hero' => 'Voorpagina, bovenaan', 'home' => 'Voorpagina, verder', 'season' => 'Seizoenen', 'vez' => 'Vézelay', 'prac' => 'Praktisch', 'house' => 'Huizen', 'cmp' => 'Vergelijking', 'river' => 'De rivier', 'reviews' => 'Reviews', 'koert' => 'Over Koert', 'book' => 'Prijzen en boeken', 'form' => 'Aanvraagformulier', 'quote' => 'Prijsoverzicht', 'line' => 'Regels in de prijs', 'err' => 'Foutmeldingen', 'status' => 'Boekingspagina van de gast', 'guide' => 'Handleiding (na betaling)', 'area' => 'Omgeving', 'faq' => 'Vragen, kopjes', 'contact' => 'Contact', 'terms' => 'Voorwaarden en annuleren', 'privacy' => 'Privacy', 'mail' => 'Mails aan gasten', 'site' => 'Naam en omschrijving', 'nav' => 'Menu', 'footer' => 'Onderaan', '404' => 'Pagina niet gevonden'];
$sec = $seg[1] ?? ''; $id = (int)($seg[2] ?? 0); $to = fn(string $p = '') => url(rtrim("beheer/$p", '/'));
$post = $method === 'POST'; if ($post) check_csrf();
$in = fn(string $k, string $d = '') => is_scalar($_POST[$k] ?? null) ? trim((string)$_POST[$k]) : $d;
$flash = function (string $m, string $where, bool $bad = false) use ($to): never { $_SESSION['flash'] = [$m, $bad]; redirect($to($where)); };
$cents = fn(string $s) => (int)round((float)str_replace(',', '.', preg_replace('/[^\d,.]/', '', $s)) * 100);
$eur = fn(int|string $c) => rtrim(rtrim(number_format($c / 100, 2, ',', ''), '0'), ',');

function page(string $title, string $html, bool $nav = true): never {
    global $sec, $to; $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> | Beheer</title><meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= asset('site.css') ?>"><link rel="stylesheet" href="<?= asset('admin.css') ?>"><link rel="icon" href="<?= asset('img/icon.svg') ?>"></head><body class="admin">
<?php if ($nav): ?><header class="bar"><a class="brand" href="<?= e($to()) ?>">Beheer</a><nav><?php foreach (NAV as $k => $n): ?><a href="<?= e($to($k)) ?>"<?= $sec === $k || ($k === '' && $sec === 'boeking') ? ' aria-current="page"' : '' ?>><?= e($n) ?></a><?php endforeach ?></nav>
<form method="post" action="<?= e($to('uit')) ?>"><?= csrf() ?><button class="plain">Uitloggen</button></form></header><?php endif ?>
<main><?php if ($f): ?><p class="<?= $f[1] ? 'err' : 'ok' ?>" role="status"><?= e($f[0]) ?></p><?php endif ?><h1><?= e($title) ?></h1><?= $html ?></main></body></html><?php exit;
}

// Eerste keer: wachtwoord kiezen met de code uit data/instelcode.txt
if (setting('password') === '' || is_file(setup_file())) {
    $code = setup_code();
    if ($post && $sec === 'instellen') {
        if (!rate_ok('setup', 10, 900)) $flash('Te veel pogingen. Wacht een kwartier.', 'instellen', true);
        if (!hash_equals($code, $in('code'))) $flash('De code klopt niet.', 'instellen', true);
        if (strlen((string)$_POST['pw']) < 12) $flash('Kies een wachtwoord van minstens 12 tekens.', 'instellen', true);
        set_setting('password', password_hash((string)$_POST['pw'], PASSWORD_DEFAULT)); unlink(setup_file()); login((string)$_POST['pw']); $flash('Je wachtwoord is ingesteld.', '');
    }
    if ($sec !== 'instellen') redirect($to('instellen'));
    page('Wachtwoord instellen', '<p>Open op je hosting het bestand <code>data/instelcode.txt</code> en neem de code over.</p><form method="post" class="small">' . csrf() . '<label>Code<input name="code" required autocomplete="off"></label><label>Nieuw wachtwoord (minstens 12 tekens)<input type="password" name="pw" minlength="12" required autocomplete="new-password"></label><button class="btn">Wachtwoord instellen</button></form>', false);
}
if (!logged_in()) {
    if ($post && $sec === 'login') {
        if (!rate_ok('login', 8, 900)) $flash('Te veel pogingen. Wacht een kwartier.', 'login', true);
        if (login((string)($_POST['pw'] ?? ''))) redirect($to());
        $flash('Dit wachtwoord klopt niet.', 'login', true);
    }
    if ($sec !== 'login') redirect($to('login'));
    page('Inloggen', '<form method="post" class="small">' . csrf() . '<label>Wachtwoord<input type="password" name="pw" required autofocus autocomplete="current-password"></label><button class="btn">Inloggen</button></form>', false);
}
if ($sec === 'uit' && $post) { $_SESSION = []; session_destroy(); redirect($to('login')); }
if (in_array($sec, ['login', 'instellen'], true)) redirect($to());

$range = fn(string $a, string $b) => e(fmt_date($a, false) . ' - ' . fmt_date($b));
ob_start();
switch ($sec) {
case '':
    expire_requests();
    $todo = [];
    if (setting('iban') === '') $todo[] = ['Vul je IBAN in. Zonder kun je geen aanvraag goedkeuren.', 'instellingen'];
    if (setting('cancel_published') !== '1') $todo[] = ['Lees de annuleringsvoorwaarden (nu een voorstel) en publiceer ze.', 'instellingen'];
    if (setting('wifi_name') === '') $todo[] = ['Vul de wifi-gegevens in. Gasten zien ze pas na betaling.', 'instellingen'];
    if (!val("SELECT 1 FROM channels WHERE url<>''")) $todo[] = ['Koppel je andere platformen, anders kun je dubbel geboekt worden.', 'koppelingen'];
    if (val("SELECT 1 FROM channels WHERE error<>''")) $todo[] = ['Een koppeling geeft een fout. De oude blokkades staan er nog, maar nieuwe boekingen mis je.', 'koppelingen'];
    if (val('SELECT ok FROM mails ORDER BY id DESC LIMIT 1') === 0) $todo[] = ['De laatste mail kon niet worden verstuurd.', 'instellingen'];
    if (setting('live') !== '1') $todo[] = ['De site is nog verborgen voor Google.', 'instellingen'];
    if ($todo) { echo '<section class="todo"><h2>Nog doen</h2><ul>'; foreach ($todo as [$m, $w]) echo '<li><a href="' . e($to($w)) . '">' . e($m) . '</a></li>'; echo '</ul></section>'; }
    foreach (conflicts() as $c) echo '<p class="err">Dubbel: huis ' . e($c['house']) . ', ' . e($c['name']) . ' (' . $range($c['start'], $c['end']) . ') botst met ' . e($c['channel'] ?? 'een blokkade') . ' (' . $range($c['kstart'], $c['kend']) . ').</p>';
    $lists = ['Wacht op jou' => "status='requested' ORDER BY created", 'Wacht op aanbetaling' => "status='accepted' ORDER BY start", 'Komt eraan' => "status='paid' AND end>='" . today() . "' ORDER BY start", 'Eerder of niet doorgegaan' => "(status IN ('declined','expired','cancelled') OR (status='paid' AND end<'" . today() . "')) ORDER BY start DESC LIMIT 100"];
    foreach ($lists as $n => $w) { $r = rows("SELECT * FROM bookings WHERE $w"); echo '<h2>' . e($n) . '</h2>'; if (!$r) { echo '<p class="hint">Geen boekingen.</p>'; continue; }
        echo '<table class="list"><tbody>'; foreach ($r as $b) echo '<tr><td>' . plate($b['house']) . '</td><td><a href="' . e($to("boeking/{$b['id']}")) . '">' . e($b['name']) . '</a></td><td>' . $range($b['start'], $b['end']) . '</td><td>' . e(money((int)$b['total'])) . '</td><td>' . e(ST[$b['status']]) . ($b['source'] !== 'website' ? ', via ' . e($b['source']) : '') . '</td></tr>'; echo '</tbody></table>'; }
    $title = 'Boekingen'; break;

case 'boeking':
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]) ?? redirect($to());
    if ($post) {
        if ($in('do') === 'note') { q('UPDATE bookings SET note=? WHERE id=?', [$in('note'), $id]); $flash('Notitie opgeslagen.', "boeking/$id"); }
        if ($in('do') === 'wis' && !in_array($b['status'], ['requested', 'accepted', 'paid'], true)) { q('DELETE FROM bookings WHERE id=?', [$id]); q('DELETE FROM mails WHERE rcpt=?', [$b['email']]); $flash('Boeking en gastgegevens gewist.', ''); }
        if ($in('do') === 'accepted') sync_all(60, $b['house']);
        $x = set_status($id, $in('do'));
        $flash(match ($x) { null => 'Opgeslagen. De gast krijgt een mail.', 'setup' => 'Vul eerst je IBAN in en publiceer de annuleringsvoorwaarden bij Instellingen.', 'taken' => 'Deze week is intussen bezet. Goedkeuren kan niet meer.', default => 'Dit kan niet bij de huidige status.' }, "boeking/$id", $x !== null);
    }
    echo '<p>' . plate($b['house'], 'big') . '</p><p class="lead">' . $range($b['start'], $b['end']) . '<br><strong>' . e(ST[$b['status']]) . '</strong></p>';
    if ($b['expires']) echo '<p>De week blijft vastgehouden tot ' . date('j-n-Y H:i', (int)$b['expires']) . '.</p>';
    $acts = ['requested' => ['accepted' => 'Goedkeuren', 'declined' => 'Afwijzen'], 'expired' => ['accepted' => 'Alsnog goedkeuren', 'declined' => 'Afwijzen'], 'accepted' => ['paid' => 'Aanbetaling is binnen', 'cancelled' => 'Annuleren'], 'paid' => ['cancelled' => 'Annuleren'], 'declined' => ['wis' => 'Gegevens wissen'], 'cancelled' => ['wis' => 'Gegevens wissen']][$b['status']] ?? [];
    echo '<form method="post" class="acts">' . csrf(); foreach ($acts as $k => $n) echo '<button name="do" value="' . $k . '" class="' . (in_array($k, ['accepted', 'paid'], true) ? 'btn' : 'plain') . '">' . $n . '</button>'; echo '</form>';
    echo '<p>' . (int)$b['adults'] . ' volwassenen, ' . (int)$b['children'] . ' kinderen, taal ' . e(LANGS[$b['lang']]) . '<br><a href="mailto:' . e($b['email']) . '">' . e($b['email']) . '</a><br>' . e($b['phone']) . '</p>';
    if ($b['message'] !== '') echo '<blockquote>' . nl2br(e($b['message'])) . '</blockquote>';
    echo quote_html(['lines' => json_decode($b['quote'], true), 'total' => (int)$b['total'], 'down' => (int)$b['down'], 'borg' => (int)$b['borg']]) . '<p>Kenmerk bij de betaling: <strong>V' . $id . '</strong><br><a href="' . e(url("{$b['lang']}/b/{$b['token']}")) . '">Pagina van de gast</a></p>';
    echo '<form method="post">' . csrf() . '<label>Notitie, alleen voor jou<textarea name="note" rows="3">' . e($b['note']) . '</textarea></label><button class="plain" name="do" value="note">Notitie opslaan</button></form>';
    $title = $b['name']; break;

case 'agenda':
    if ($post) {
        if ($del = (int)$in('del')) { q('DELETE FROM blocks WHERE id=? AND channel_id IS NULL', [$del]); $flash('Blokkade weggehaald.', 'agenda'); }
        $h = $in('house'); $a = $in('from'); $z = $in('to');
        if (!isset(HOUSES[$h]) || !valid_date($a) || !valid_date($z) || $z <= $a) $flash('Kies een begin en een later einde.', 'agenda', true);
        if (!is_free($h, $a, $z)) $flash('In die periode is het huis al bezet.', 'agenda', true);
        q('INSERT INTO blocks(house,start,end,label) VALUES(?,?,?,?)', [$h, $a, $z, clean_line($in('label', 'Geblokkeerd'))]); $flash('Periode geblokkeerd.', 'agenda');
    }
    echo '<form method="post" class="row">' . csrf() . '<label>Huis<select name="house"><option>26</option><option>28</option></select></label><label>Van<input type="date" name="from" required></label><label>Tot (vertrekdag)<input type="date" name="to" required></label><label>Reden<input name="label" placeholder="Eigen gebruik"></label><button class="btn">Blokkeren</button></form>';
    foreach (HOUSES as $h => $_) {
        echo '<h2>' . plate((string)$h) . ' ' . e(house_name((string)$h)) . '</h2>';
        $r = rows("SELECT start,end,name label,status,id bid,NULL kid,NULL ch FROM bookings WHERE house=? AND end>=? AND status IN " . HOLDING . " UNION ALL SELECT k.start,k.end,k.label,'',NULL,k.id,c.name FROM blocks k LEFT JOIN channels c ON c.id=k.channel_id WHERE k.house=? AND k.end>=? ORDER BY 1", [(string)$h, today(), (string)$h, today()]);
        if (!$r) { echo '<p class="hint">Alles is nog vrij.</p>'; continue; }
        echo '<table class="list"><tbody>'; foreach ($r as $x) echo '<tr><td>' . $range($x['start'], $x['end']) . '</td><td>' . ($x['bid'] ? '<a href="' . e($to("boeking/{$x['bid']}")) . '">' . e($x['label']) . '</a>' : e($x['label'])) . '</td><td>' . e($x['bid'] ? ST[$x['status']] : ($x['ch'] ?? 'Zelf geblokkeerd')) . '</td><td>' . ($x['kid'] && !$x['ch'] ? '<form method="post">' . csrf() . '<button class="plain" name="del" value="' . $x['kid'] . '">Weghalen</button></form>' : '') . '</td></tr>'; echo '</tbody></table>';
    }
    $title = 'Agenda'; break;

case 'prijzen':
    if ($post) {
        if ($in('do') === 'jaar') {
            $src = (int)$in('year'); $n = 0;
            foreach (rows('SELECT * FROM prices WHERE start LIKE ? ORDER BY start', ["$src-%"]) as $p) $n += q('INSERT OR IGNORE INTO prices VALUES(?,?)', [add_days($p['start'], 364), $p['cents']])->rowCount();
            $flash("$n weken toegevoegd. Loop de prijzen even na.", 'prijzen');
        }
        foreach ((array)($_POST['p'] ?? []) as $d => $v) { if (!valid_date((string)$d) || !is_string($v)) continue; trim($v) === '' ? q('DELETE FROM prices WHERE start=?', [$d]) : q('UPDATE prices SET cents=? WHERE start=?', [$cents($v), $d]); }
        $flash('Prijzen opgeslagen.', 'prijzen');
    }
    $r = rows('SELECT * FROM prices WHERE start>=? ORDER BY start', [today()]); $by = []; foreach ($r as $p) $by[substr($p['start'], 0, 7)][] = $p;
    echo '<p>De prijs geldt per week, voor beide huizen. Maak een veld leeg om die week van de site te halen.</p><form method="post">' . csrf() . '<div class="pricegrid">';
    foreach ($by as $m => $l) { echo '<fieldset><legend>' . e(ucfirst(month_name("$m-01")) . ' ' . substr($m, 0, 4)) . '</legend>'; foreach ($l as $p) echo '<label><span>' . e(week_label($p['start'], add_days($p['start'], 7))) . '</span><input name="p[' . $p['start'] . ']" inputmode="decimal" value="' . e($eur($p['cents'])) . '"></label>'; echo '</fieldset>'; }
    echo '</div><button class="btn">Prijzen opslaan</button></form>'; $y = (int)substr((string)val('SELECT MAX(start) FROM prices'), 0, 4); if ($y > (int)date('Y') + 1 || val('SELECT COUNT(*) FROM prices WHERE start LIKE ?', ["$y-%"]) < 10) $y--;
    echo '<h2>Volgend jaar</h2><form method="post">' . csrf() . '<input type="hidden" name="year" value="' . $y . '"><button class="plain" name="do" value="jaar">Neem de prijzen van ' . $y . ' over voor ' . ($y + 1) . '</button></form>';
    $title = 'Prijzen'; break;

case 'teksten':
    $g = isset(GROUPS[$seg[2] ?? '']) ? $seg[2] : 'hero'; $l = isset(LANGS[$seg[3] ?? '']) ? $seg[3] : 'nl'; $def = default_texts($l);
    $keys = array_filter(array_keys(default_texts('nl')), fn($k) => explode('.', (string)$k)[0] === $g);
    if ($post) {
        foreach ($keys as $k) { $v = $_POST['t'][$k] ?? null; if (!is_string($v)) continue; $v = trim(str_replace("\r\n", "\n", $v));
            $v === '' || $v === $def[$k] ? q('DELETE FROM texts WHERE lang=? AND k=?', [$l, $k]) : q('INSERT INTO texts VALUES(?,?,?) ON CONFLICT(lang,k) DO UPDATE SET v=excluded.v', [$l, $k, $v]); }
        $flash('Teksten opgeslagen.', "teksten/$g/$l");
    }
    echo '<nav class="tabs">'; foreach (LANGS as $x => $n) echo '<a href="' . e($to("teksten/$g/$x")) . '"' . ($x === $l ? ' aria-current="true"' : '') . '>' . e($n) . '</a>'; echo '</nav><div class="split"><nav class="side">'; foreach (GROUPS as $x => $n) echo '<a href="' . e($to("teksten/$x/$l")) . '"' . ((string)$x === $g ? ' aria-current="true"' : '') . '>' . e($n) . '</a>';
    echo '</nav><form method="post">' . csrf() . '<p class="hint">Een lege regel maakt een nieuwe alinea, een streepje een lijst en ## een kopje. Een link maak je zo: [woorden](https://adres). Bij de wandelingen staat elke route op een eigen regel: naam | afstand | uitleg | link. Laat woorden tussen accolades staan, zoals {house}: daar komt vanzelf de juiste naam of prijs. Maak een veld leeg om de oorspronkelijke tekst terug te halen.</p>';
    foreach ($keys as $k) { $v = t((string)$k, [], $l); echo '<label><code>' . e($k) . '</code>' . ($l !== 'nl' ? '<small class="ref">' . nl2br(e(t((string)$k, [], 'nl'))) . '</small>' : '') . '<textarea name="t[' . e($k) . ']" rows="' . min(16, max(1, substr_count($v, "\n") + 1 + intdiv(mb_strlen($v), 90))) . '">' . e($v) . '</textarea></label>'; }
    echo '<button class="btn">Teksten opslaan</button></form></div>'; $title = 'Teksten: ' . GROUPS[$g]; break;

case 'vragen':
    if ($post) {
        if ($del = (int)$in('del')) { q('DELETE FROM faq WHERE id=?', [$del]); $flash('Vraag verwijderd.', 'vragen'); }
        $d = ['cat' => in_array($in('cat'), FAQ_CATS, true) ? $in('cat') : 'huis']; foreach (LANGS as $l => $_) $d[$l] = ['q' => trim((string)($_POST['q'][$l] ?? '')), 'a' => trim(str_replace("\r\n", "\n", (string)($_POST['a'][$l] ?? '')))];
        if ($d['nl']['q'] === '' || $d['nl']['a'] === '') $flash('Vul minstens de Nederlandse vraag en het antwoord in.', 'vragen', true);
        $j = json_encode($d, JSON_UNESCAPED_UNICODE); $s = (int)$in('sort');
        ($f = (int)$in('id')) ? q('UPDATE faq SET data=?,sort=? WHERE id=?', [$j, $s, $f]) : q('INSERT INTO faq(sort,data) VALUES(?,?)', [$s, $j]); $flash('Vraag opgeslagen.', 'vragen');
    }
    $r = rows('SELECT * FROM faq ORDER BY sort,id'); $r[] = ['id' => 0, 'sort' => count($r), 'data' => '{}'];
    foreach ($r as $x) { $d = json_decode($x['data'], true); echo '<details class="item"><summary>' . e($d['nl']['q'] ?? 'Nieuwe vraag toevoegen') . '</summary><form method="post">' . csrf() . '<input type="hidden" name="id" value="' . $x['id'] . '">';
        foreach (LANGS as $l => $n) echo '<fieldset><legend>' . e($n) . '</legend><label>Vraag<input name="q[' . $l . ']" value="' . e($d[$l]['q'] ?? '') . '"></label><label>Antwoord<textarea name="a[' . $l . ']" rows="3">' . e($d[$l]['a'] ?? '') . '</textarea></label></fieldset>';
        echo '<label class="num">Rubriek<select name="cat">'; foreach (FAQ_CATS as $c) echo '<option value="' . $c . '"' . ($c === ($d['cat'] ?? '') ? ' selected' : '') . '>' . e(t("faq.cat.$c", [], 'nl')) . '</option>'; echo '</select></label>';
        echo '<label class="num">Volgorde<input type="number" name="sort" value="' . (int)$x['sort'] . '"></label><button class="btn">Vraag opslaan</button> ' . ($x['id'] ? '<button class="plain" name="del" value="' . $x['id'] . '" formnovalidate>Verwijderen</button>' : '') . '</form></details>'; }
    $title = 'Vragen'; break;

case 'reviews':
    if ($post) {
        if ($del = (int)$in('del')) { q('DELETE FROM reviews WHERE id=?', [$del]); $flash('Review verwijderd.', 'reviews'); }
        if ($in('name') === '' || $in('body') === '' || !valid_date($in('date'))) $flash('Vul naam, datum en tekst in.', 'reviews', true);
        $v = [clean_line($in('name')), $in('date'), $in('body'), isset($_POST['visible']) ? 1 : 0, (int)$in('sort')];
        ($f = (int)$in('id')) ? q('UPDATE reviews SET name=?,date=?,body=?,visible=?,sort=? WHERE id=?', [...$v, $f]) : q('INSERT INTO reviews(name,date,body,visible,sort) VALUES(?,?,?,?,?)', $v); $flash('Review opgeslagen.', 'reviews');
    }
    echo '<p>De eerste vijf staan op de voorpagina. Neem reviews letterlijk over en verzin ze nooit: nepreviews zijn in de EU verboden.</p>';
    $r = rows('SELECT * FROM reviews ORDER BY sort,id'); $r[] = ['id' => 0, 'name' => '', 'date' => today(), 'body' => '', 'visible' => 1, 'sort' => count($r)];
    foreach ($r as $x) echo '<details class="item"><summary>' . e($x['name'] ?: 'Nieuwe review toevoegen') . '</summary><form method="post">' . csrf() . '<input type="hidden" name="id" value="' . $x['id'] . '"><label>Naam<input name="name" value="' . e($x['name']) . '"></label><label>Datum<input type="date" name="date" value="' . e($x['date']) . '"></label><label>Tekst<textarea name="body" rows="5">' . e($x['body']) . '</textarea></label><label class="num">Volgorde<input type="number" name="sort" value="' . (int)$x['sort'] . '"></label><label class="check"><input type="checkbox" name="visible"' . ($x['visible'] ? ' checked' : '') . '> Tonen op de site</label><button class="btn">Review opslaan</button> ' . ($x['id'] ? '<button class="plain" name="del" value="' . $x['id'] . '" formnovalidate>Verwijderen</button>' : '') . '</form></details>';
    $title = 'Reviews'; break;

case 'fotos':
    if ($post) {
        if ($del = (int)$in('del')) { $p = row('SELECT * FROM photos WHERE id=?', [$del]); q('DELETE FROM photos WHERE id=?', [$del]); if ($p && str_starts_with($p['file'], 'uploads/')) foreach ([720, 1800] as $w) @unlink(ROOT . "/public/{$p['file']}-$w.webp"); $flash('Foto verwijderd.', 'fotos'); }
        if ($f = (int)$in('id')) { $a = []; foreach (LANGS as $l => $_) $a[$l] = clean_line((string)($_POST['alt'][$l] ?? ''), 200); q('UPDATE photos SET alt=?,sort=? WHERE id=?', [json_encode($a, JSON_UNESCAPED_UNICODE), (int)$in('sort'), $f]); $flash('Foto opgeslagen.', 'fotos'); }
        if (isset(HOUSES[$in('house')])) { $bad = []; $n = 0; foreach ((array)($_FILES['f']['tmp_name'] ?? []) as $i => $tmp) { if (($_FILES['f']['error'][$i] ?? 1) !== UPLOAD_ERR_OK) { $bad[] = 'Een foto was te groot voor de server.'; continue; } ($m = save_photo($tmp, $in('house'))) ? $bad[] = $m : $n++; } $flash("$n foto's toegevoegd. " . implode(' ', array_unique($bad)), 'fotos', (bool)$bad); }
        $flash('Er is niets geüpload. Misschien was het bestand te groot.', 'fotos', true);
    }
    echo '<p>De eerste foto staat bovenaan de huispagina, de eerste twee staan op de voorpagina. Gebruik alleen foto\'s die van jou zijn.</p><form method="post" enctype="multipart/form-data" class="row">' . csrf() . '<label>Huis<select name="house"><option>26</option><option>28</option></select></label><label>Foto\'s<input type="file" name="f[]" accept="image/jpeg,image/png,image/webp" multiple required></label><button class="btn">Foto\'s toevoegen</button></form>';
    foreach (HOUSES as $h => $_) { echo '<h2>' . plate((string)$h) . ' ' . e(house_name((string)$h)) . '</h2><div class="thumbs">'; foreach (photos((string)$h) as $p) { echo '<form method="post"><img src="' . e(url($p['file'] . '-720.webp')) . '" alt="" loading="lazy">' . csrf() . '<input type="hidden" name="id" value="' . $p['id'] . '">'; foreach (LANGS as $l => $n) echo '<label>' . e($n) . '<input name="alt[' . $l . ']" value="' . e($p['alt_all'][$l] ?? '') . '"></label>'; echo '<label>Volgorde<input type="number" name="sort" value="' . (int)$p['sort'] . '"></label><button class="plain">Opslaan</button> <button class="plain" name="del" value="' . $p['id'] . '">Verwijderen</button></form>'; } echo '</div>'; }
    $title = "Foto's"; break;

case 'koppelingen':
    if ($post) {
        $c = (int)$in('id');
        switch ($in('do')) {
            case 'add': $u = str_replace('webcal://', 'https://', $in('url')); if (!isset(HOUSES[$in('house')]) || $in('name') === '') $flash('Kies een huis en vul de naam van het platform in.', 'koppelingen', true); if ($u !== '' && !preg_match('#^https?://#', $u)) $flash('De iCal-link moet met https:// beginnen.', 'koppelingen', true);
                q('INSERT INTO channels(house,name,url,token) VALUES(?,?,?,?)', [$in('house'), clean_line($in('name'), 60), $u, bin2hex(random_bytes(16))]); $n = row('SELECT * FROM channels WHERE id=?', [(int)db()->lastInsertId()]); $ok = sync_channel($n); $flash($ok ? 'Platform toegevoegd.' : 'Platform toegevoegd, maar ophalen lukte niet. Zie hieronder.', 'koppelingen', !$ok);
            case 'url': $u = str_replace('webcal://', 'https://', $in('url')); if ($u !== '' && !preg_match('#^https?://#', $u)) $flash('De iCal-link moet met https:// beginnen.', 'koppelingen', true); q("UPDATE channels SET url=?,error='' WHERE id=?", [$u, $c]); $n = row('SELECT * FROM channels WHERE id=?', [$c]); $ok = $n && sync_channel($n); $flash($ok ? 'Opgeslagen.' : 'Opgeslagen, maar ophalen lukte niet.', 'koppelingen', !$ok);
            case 'del': q('DELETE FROM channels WHERE id=?', [$c]); $flash('Platform en de blokkades daarvan zijn weggehaald.', 'koppelingen');
            case 'sync': sync_all(); $bad = val("SELECT 1 FROM channels WHERE error<>''"); $flash($bad ? 'Niet alles kon worden opgehaald.' : 'Alle agenda\'s zijn bijgewerkt.', 'koppelingen', (bool)$bad);
            case 'key': $k = 'vz_' . bin2hex(random_bytes(24)); q('INSERT INTO api_keys(name,hash,created) VALUES(?,?,?)', [clean_line($in('name', 'API'), 60) ?: 'API', hash('sha256', $k), time()]); $flash("Je nieuwe sleutel, bewaar hem nu want je ziet hem maar één keer: $k", 'koppelingen');
            case 'delkey': q('DELETE FROM api_keys WHERE id=?', [$c]); $flash('Sleutel ingetrokken.', 'koppelingen');
        }
        redirect($to('koppelingen'));
    }
    echo '<p>Elk platform met een iCal-agenda kan meedoen, zoals Airbnb, Booking.com, Vrbo, Micazu of Natuurhuisje. Plak hier hun link en zet onze link bij hen. Platformen halen onze agenda op wanneer zij willen, soms pas na uren. Een kleine kans op dubbele boekingen blijft dus bestaan.</p>';
    foreach (rows('SELECT * FROM channels ORDER BY house,name') as $c) echo '<section class="chan"><h2>' . plate($c['house']) . ' ' . e($c['name']) . '</h2>' . ($c['error'] ? '<p class="err">' . e($c['error']) . '</p>' : '') . '<p class="hint">' . ($c['last_ok'] ? 'Laatst gelukt: ' . date('j-n-Y H:i', (int)$c['last_ok']) . ', ' . (int)val('SELECT COUNT(*) FROM blocks WHERE channel_id=?', [$c['id']]) . ' bezette periodes' : 'Nog niets opgehaald') . '</p><form method="post">' . csrf() . '<input type="hidden" name="id" value="' . $c['id'] . '"><label>iCal-link van ' . e($c['name']) . '<input name="url" value="' . e($c['url']) . '"></label><label>Deze link zet je bij ' . e($c['name']) . '<input readonly value="' . e(abs_url("ical/{$c['token']}.ics")) . '"></label><button class="plain" name="do" value="url">Opslaan en ophalen</button> <button class="plain" name="do" value="del">Platform weghalen</button></form></section>';
    echo '<h2>Platform toevoegen</h2><form method="post" class="row">' . csrf() . '<label>Huis<select name="house"><option>26</option><option>28</option></select></label><label>Naam<input name="name" required placeholder="Airbnb"></label><label>iCal-link (mag later)<input name="url" placeholder="https://"></label><button class="btn" name="do" value="add">Toevoegen</button></form><form method="post">' . csrf() . '<button class="plain" name="do" value="sync">Alles nu ophalen</button></form>';
    echo '<h2>Automatisch ophalen</h2><p>Laat je hosting dit adres elke 15 minuten openen (bij je host heet dat een cronjob):</p><input readonly value="' . e(abs_url('cron/' . setting('cron_key'))) . '">';
    echo '<h2>API-sleutels</h2><p>Voor een channelmanager of eigen koppeling. De uitleg staat in <code>API.md</code>. Met een sleutel kun je gastgegevens lezen, dus geef hem alleen aan wie je vertrouwt.</p>';
    foreach (rows('SELECT * FROM api_keys') as $k) echo '<form method="post" class="line">' . csrf() . '<input type="hidden" name="id" value="' . $k['id'] . '">' . e($k['name']) . ', ' . ($k['used'] ? 'laatst gebruikt op ' . date('j-n-Y', (int)$k['used']) : 'nog niet gebruikt') . ' <button class="plain" name="do" value="delkey">Intrekken</button></form>';
    echo '<form method="post" class="row">' . csrf() . '<label>Waarvoor?<input name="name" required></label><button class="plain" name="do" value="key">Sleutel maken</button></form>';
    $title = 'Koppelingen'; break;

case 'instellingen':
    $money = ['extra_adult' => 'Extra volwassene per week', 'extra_child' => 'Extra kind per week', 'dog' => 'Hond per week', 'cleaning' => 'Schoonmaak', 'tax' => 'Toeristenbelasting per volwassene per nacht', 'sheets_single' => 'Lakens eenpersoonsbed', 'sheets_double' => 'Lakens tweepersoonsbed', 'kitchen' => 'Keukendoeken', 'towels' => 'Handdoeken per persoon', 'solo_price' => 'Weekprijs voor wie alleen komt', 'solo_max' => 'Die prijs geldt in weken tot en met', 'borg' => 'Borg', 'borg_heating' => 'Extra borg per stookweek', 'kwh' => 'Stroom per kWh'];
    $text = ['iban' => 'IBAN', 'iban_name' => 'Naam bij de rekening', 'email' => 'Mailadres (hier komen aanvragen binnen)', 'phone' => 'Telefoon', 'site_url' => 'Adres van de site', 'wifi_name' => 'Wifi: netwerk', 'wifi_pass' => 'Wifi: wachtwoord', 'heating_until' => 'Stookperiode tot (maand-dag)', 'heating_from' => 'Stookperiode vanaf (maand-dag)'];
    $int = ['max_people' => 'Meeste personen per huis', 'down_pct' => 'Aanbetaling in procenten', 'hold_hours' => 'Aanvraag vasthouden, in uren'];
    if ($post) {
        if ($in('do') === 'pw') { if (!password_verify((string)$_POST['old'], setting('password')) || strlen((string)$_POST['pw']) < 12) $flash('Je oude wachtwoord klopt niet of het nieuwe is korter dan 12 tekens.', 'instellingen', true); set_setting('password', password_hash((string)$_POST['pw'], PASSWORD_DEFAULT)); login((string)$_POST['pw']); $flash('Wachtwoord gewijzigd.', 'instellingen'); }
        $iban = strtoupper(str_replace(' ', '', $in('iban')));
        if ($iban !== '') { $x = substr($iban, 4) . substr($iban, 0, 4); $m = 0; if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $iban)) foreach (str_split($x) as $ch) $m = (int)(($m . (ctype_alpha($ch) ? ord($ch) - 55 : $ch)) % 97); if ($m !== 1) $flash('Dit IBAN klopt niet. Er is niets opgeslagen.', 'instellingen', true); }
        if (!filter_var($in('email'), FILTER_VALIDATE_EMAIL) || !preg_match('#^https?://[^/\s]+(/\S*)?$#', $in('site_url')) || !preg_match('/^\d\d-\d\d$/', $in('heating_until')) || !preg_match('/^\d\d-\d\d$/', $in('heating_from'))) $flash('Controleer het mailadres, het adres van de site en de stookperiode (bijvoorbeeld 04-17). Er is niets opgeslagen.', 'instellingen', true);
        foreach ($money as $k => $_) set_setting($k, (string)$cents($in($k))); foreach ($text as $k => $_) set_setting($k, $k === 'iban' ? trim(chunk_split($iban, 4, ' ')) : $in($k)); foreach ($int as $k => $_) set_setting($k, (string)max(1, (int)$in($k)));
        set_setting('key_info', $in('key_info')); set_setting('cancel_published', isset($_POST['cancel_published']) ? '1' : '0'); set_setting('live', isset($_POST['live']) ? '1' : '0'); $flash('Instellingen opgeslagen.', 'instellingen');
    }
    echo '<form method="post">' . csrf() . '<h2>Voor je live gaat</h2><blockquote>' . rich(t('terms.cancel')) . '</blockquote><p><a href="' . e($to('teksten/terms/nl')) . '">Pas deze voorwaarden aan</a>, in alle talen.</p><label class="check"><input type="checkbox" name="cancel_published"' . (setting('cancel_published') === '1' ? ' checked' : '') . '> Deze annuleringsvoorwaarden kloppen en mogen op de site</label><label class="check"><input type="checkbox" name="live"' . (setting('live') === '1' ? ' checked' : '') . '> Google mag de site vinden</label><h2>Gegevens</h2><div class="grid wide">';
    foreach ($text as $k => $n) echo '<label>' . e($n) . '<input name="' . $k . '" value="' . e(setting($k)) . '"></label>';
    echo '</div><label>Sleutelinformatie (gasten zien dit pas na de aanbetaling)<textarea name="key_info" rows="4">' . e(setting('key_info')) . '</textarea></label><h2>Bedragen in euro</h2><div class="grid wide">'; foreach ($money as $k => $n) echo '<label>' . e($n) . '<input name="' . $k . '" inputmode="decimal" value="' . e($eur(setting($k))) . '"></label>'; foreach ($int as $k => $n) echo '<label>' . e($n) . '<input type="number" min="1" name="' . $k . '" value="' . e(setting($k)) . '"></label>';
    echo '</div><button class="btn">Instellingen opslaan</button></form><h2>Wachtwoord wijzigen</h2><form method="post" class="row">' . csrf() . '<label>Oud wachtwoord<input type="password" name="old" required autocomplete="current-password"></label><label>Nieuw wachtwoord<input type="password" name="pw" minlength="12" required autocomplete="new-password"></label><button class="plain" name="do" value="pw">Wijzigen</button></form><h2>Laatste mails</h2>';
    foreach (rows('SELECT * FROM mails ORDER BY id DESC LIMIT 15') as $m) echo '<details class="item"><summary>' . ($m['ok'] ? '' : 'Niet verstuurd: ') . e($m['subject']) . '</summary><p class="hint">Aan ' . e($m['rcpt']) . ', ' . date('j-n-Y H:i', (int)$m['ts']) . '</p><p>' . nl2br(e($m['body'])) . '</p></details>';
    $title = 'Instellingen'; break;
default: redirect($to());
}
page($title, (string)ob_get_clean());
