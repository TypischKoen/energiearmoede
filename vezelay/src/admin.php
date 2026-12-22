<?php
declare(strict_types=1);
// Beheer. $seg en $method komen uit public/index.php
session(); lang('nl');
header('Cache-Control: no-store'); header('X-Robots-Tag: noindex');
const NAV = ['' => 'Start', 'agenda' => 'Agenda', 'prijzen' => 'Prijzen', 'site' => 'Website aanpassen', 'instellingen' => 'Instellingen'];
const PARENT = ['gast' => 'agenda', 'boeking' => '', 'nieuw' => '', 'oud' => '', 'teksten' => 'site', 'vragen' => 'site', 'reviews' => 'site', 'fotos' => 'site', 'koppelingen' => 'instellingen'];
const GROUPS = [
    'Pagina\'s' => ['hero' => 'Voorpagina, bovenaan', 'home' => 'Voorpagina, verder', 'season' => 'Voorpagina, seizoenen', 'cmp' => 'Voorpagina, huizen vergelijken', 'koert' => 'Voorpagina, over Koert', 'reviews' => 'Voorpagina, kop bij reviews', 'house' => 'De twee huizen', 'vez' => 'Vézelay', 'area' => 'Omgeving', 'tip' => 'Omgeving, de tipspagina\'s', 'river' => 'De rivier', 'prac' => 'Praktisch', 'book' => 'Prijzen en boeken', 'faq' => 'Vragen, kopjes', 'contact' => 'Contact', 'privacy' => 'Privacy'],
    'Boeken en betalen' => ['contract' => 'Contract', 'terms' => 'Voorwaarden en annuleren', 'mail' => 'Mails aan gasten', 'story' => 'Nieuwsbrieven', 'guide' => 'Handleiding voor gasten', 'status' => 'Boekingspagina van de gast', 'pay' => 'Betalen', 'form' => 'Aanvraagformulier', 'quote' => 'Prijsoverzicht', 'line' => 'Regels in de prijs', 'refund' => 'Geld terug'],
    'Kleine teksten' => ['nav' => 'Menu', 'footer' => 'Onderaan elke pagina', 'sky' => 'Zon, maan en bijzondere dagen, onderaan', 'seo' => 'Titels en omschrijvingen in Google', 'stories' => 'Verhalen, kopjes', 'site' => 'Naam en omschrijving voor Google', 'err' => 'Foutmeldingen', '404' => 'Pagina niet gevonden']];
$sec = $seg[1] ?? ''; $id = (int)($seg[2] ?? 0); $to = fn(string $p = '') => url(rtrim("beheer/$p", '/'));
$post = $method === 'POST'; if ($post) check_csrf();
$in = fn(string $k, string $d = '') => is_scalar($_POST[$k] ?? null) ? trim((string)$_POST[$k]) : $d;
$flash = function (string $m, string $where, bool $bad = false) use ($to): never { $_SESSION['flash'] = [$m, $bad]; redirect($to($where)); };
$cents = fn(string $s) => (int)round((float)str_replace(',', '.', preg_replace('/[^\d,.]/', '', $s)) * 100);
$eur = fn(int|string $c) => preg_replace('/,00$/', '', number_format($c / 100, 2, ',', ''));

function page(string $title, string $html, bool $nav = true): never {
    global $sec, $to; $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); ?>
<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> | Beheer</title><meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= asset('site.css') ?>"><link rel="stylesheet" href="<?= asset('admin.css') ?>"><link rel="icon" href="<?= asset('img/icon.svg') ?>">
<link rel="manifest" href="<?= e($to('app.webmanifest')) ?>" crossorigin="use-credentials"><link rel="apple-touch-icon" href="<?= asset('img/app-192.png') ?>"><meta name="apple-mobile-web-app-title" content="Vezelay"><meta name="theme-color" content="#1F3A36"></head><body class="admin">
<?php if ($nav): $cur = PARENT[$sec] ?? $sec; ?><header class="bar"><nav><?php foreach (NAV as $k => $n): ?><a href="<?= e($to($k)) ?>"<?= $cur === $k ? ' aria-current="page"' : '' ?>><?= e($n) ?></a><?php endforeach ?></nav>
<a href="<?= e(url('nl/')) ?>" target="_blank" rel="noopener">Bekijk de website</a><form method="post" action="<?= e($to('uit')) ?>"><?= csrf() ?><button class="plain">Uitloggen</button></form></header><?php endif ?>
<main><?php if ($f): ?><p class="<?= $f[1] ? 'err' : 'ok' ?>" role="status"><?= e($f[0]) ?></p><?php endif ?><h1><?= e($title) ?></h1><?= $html ?></main><script src="<?= asset('admin.js') ?>" defer></script></body></html><?php exit;
}

// Hiermee kan het beheer als icoon op een telefoon
if ($sec === 'app.webmanifest') { header('Content-Type: application/manifest+json'); exit(json_encode(['name' => 'Beheer Vezelay', 'short_name' => 'Vezelay', 'lang' => 'nl', 'id' => $to(), 'start_url' => $to(), 'scope' => $to(), 'display' => 'standalone', 'background_color' => '#ffffff', 'theme_color' => '#1F3A36',
    'icons' => array_map(fn($n) => ['src' => asset("img/app-$n.png"), 'sizes' => "{$n}x$n", 'type' => 'image/png', 'purpose' => 'any maskable'], [192, 512])], JSON_UNESCAPED_SLASHES)); }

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
    page('Wachtwoord instellen', '<p>Open op je hosting het bestand <code>data/instelcode.txt</code> en neem de code over.</p><form method="post" class="small">' . csrf() . '<label>Code<input name="code" required autocomplete="off"></label><label>Nieuw wachtwoord (minstens 12 tekens, bijvoorbeeld drie losse woorden)<input type="password" name="pw" minlength="12" required autocomplete="new-password"></label><button class="btn">Wachtwoord instellen</button></form>', false);
}
if (!logged_in()) {
    if ($sec === 'vergeten') {
        if ($post) {
            if (!rate_ok('reset', 3, 3600)) $flash('Je hebt net al een paar mails gevraagd. Wacht een uur.', 'login', true);
            $tok = bin2hex(random_bytes(20)); set_setting('reset', hash('sha256', $tok) . '|' . (time() + 3600));
            $ok = send_mail(setting('email'), 'Nieuw wachtwoord voor het beheer', "Klik op deze link om een nieuw wachtwoord te kiezen. Hij werkt een uur.\n\n" . abs_url("beheer/herstel/$tok") . "\n\nHeb je dit niet zelf gevraagd? Dan hoef je niets te doen.", '', false);
            $flash($ok ? 'Er is een mail gestuurd naar ' . setting('email') . '. Klik op de link in die mail.' : 'De mail kon niet worden verstuurd.', 'login', !$ok);
        }
        page('Wachtwoord vergeten', '<p>We sturen een link naar ' . e(setting('email')) . '. Daarmee kies je een nieuw wachtwoord.</p><form method="post">' . csrf() . '<button class="btn">Stuur mij de link</button></form><p><a href="' . e($to('login')) . '">Terug naar inloggen</a></p>', false);
    }
    if ($sec === 'herstel') {
        header('Referrer-Policy: no-referrer'); [$hash, $until] = explode('|', setting('reset')) + ['', '0'];
        if ($hash === '' || (int)$until < time() || !rate_ok('herstel', 20, 3600) || !hash_equals($hash, hash('sha256', $seg[2] ?? ''))) $flash('Deze link werkt niet meer. Vraag een nieuwe aan.', 'login', true);
        if ($post) {
            if (strlen((string)($_POST['pw'] ?? '')) < 12) $flash('Kies een wachtwoord van minstens 12 tekens.', 'herstel/' . $seg[2], true);
            set_setting('password', password_hash((string)$_POST['pw'], PASSWORD_DEFAULT)); set_setting('reset', ''); login((string)$_POST['pw']); $flash('Je nieuwe wachtwoord werkt.', '');
        }
        page('Nieuw wachtwoord', '<form method="post" class="small">' . csrf() . '<label>Nieuw wachtwoord (minstens 12 tekens, bijvoorbeeld drie losse woorden)<input type="password" name="pw" minlength="12" required autofocus autocomplete="new-password"></label><button class="btn">Opslaan en inloggen</button></form>', false);
    }
    if ($post && $sec === 'login') {
        if (!rate_ok('login', 8, 900)) $flash('Te veel pogingen. Wacht een kwartier.', 'login', true);
        if (login((string)($_POST['pw'] ?? ''))) { if (isset($_POST['stay'])) stay(); $go = $_SESSION['na'] ?? ''; unset($_SESSION['na']); redirect($to($go)); }
        $flash('Dit wachtwoord klopt niet.', 'login', true);
    }
    if ($sec === 'boeking' && !$post) $_SESSION['na'] = "boeking/$id"; // na het inloggen meteen door naar de boeking uit de mail
    if ($sec !== 'login') redirect($to('login'));
    page('Inloggen', '<form method="post" class="small">' . csrf() . '<label>Wachtwoord<input type="password" name="pw" required autofocus autocomplete="current-password"></label><label class="check"><input type="checkbox" name="stay" value="1" checked> Ingelogd blijven op dit apparaat</label><p class="hint">Vink dit uit op een computer die niet van jou is.</p><button class="btn">Inloggen</button></form><p><a href="' . e($to('vergeten')) . '">Wachtwoord vergeten?</a></p>', false);
}
if ($sec === 'uit' && $post) { logout(); redirect($to('login')); }
if (in_array($sec, ['login', 'instellen', 'vergeten', 'herstel'], true)) redirect($to());

$range = fn(string $a, string $b) => e(fmt_date($a, false) . ' - ' . fmt_date($b));
$dag = fn(string $d) => DAYS['nl'][(int)date('N', strtotime($d)) - 1] . ' ' . fmt_date($d);
$huis = fn(array $b) => plate($b['house']) . ' ' . e(house_name($b['house'], 'nl'));
$err_nl = ['dates' => 'Kies een aankomst vanaf vandaag en een latere vertrekdag.', 'rent' => 'Vul de huurprijs in.'];
ob_start();
switch ($sec) {
case '':
    expire_requests();
    foreach (conflicts() as $c) echo '<p class="err">Let op, dubbel geboekt: ' . plate($c['house']) . ' ' . e($c['name']) . ' (' . $range($c['start'], $c['end']) . ') botst met ' . e($c['channel'] ?? 'een blokkade') . ' (' . $range($c['kstart'], $c['kend']) . '). Bel een van de gasten.</p>';
    $card = function (array $b, string $what, string $btn, int $money = 0) use ($to, $huis, $range, $eur) { $open = '<a class="' . ($money ? 'more' : 'btn') . '" href="' . e($to("boeking/{$b['id']}")) . '">' . e($btn) . '</a>';
        if ($money) $open = '<form method="post" action="' . e($to("boeking/{$b['id']}")) . '">' . csrf() . '<input type="hidden" name="nonce" value="' . bin2hex(random_bytes(8)) . '"><input type="hidden" name="amount" value="' . e($eur($money)) . '"><button class="btn" name="do" value="bank" data-confirm="Heb je ' . e(money($money)) . ' van ' . e($b['name']) . ' op je bankrekening zien staan?">' . e(money($money)) . ' is binnen</button> ' . $open . '</form>';
        echo '<li><div><strong>' . e($b['name']) . '</strong><span>' . $huis($b) . ', ' . $range($b['start'], $b['end']) . '</span><p>' . e($what) . '</p></div>' . $open . '</li>'; };
    ob_start();
    foreach (rows("SELECT * FROM bookings WHERE status='requested' ORDER BY created") as $b) $b['source'] === 'beheer' ? $card($b, 'Je hebt deze boeking ingevoerd. Het contract is nog niet verstuurd.', 'Contract nakijken') : $card($b, 'Wil graag komen. Beslis voor ' . date('j-n', (int)$b['expires']) . ' om ' . date('H:i', (int)$b['expires']) . ' uur, daarna komt de week weer vrij.', 'Bekijken en beslissen');
    foreach (rows("SELECT * FROM bookings WHERE status='accepted' ORDER BY start") as $b) $card($b, ($b['signed'] ? 'Is akkoord met het contract, maar het geld is nog niet binnen.' : 'Heeft het contract gekregen, maar is nog niet akkoord.') . ($b['expires'] && !received((int)$b['id']) ? ' Vervalt vanzelf na ' . fmt_date(date('Y-m-d', (int)$b['expires']), false) . '.' : ''), 'Openen', $b['signed'] ? (int)(next_payment($b)['cents'] ?? 0) : 0);
    foreach (rows("SELECT * FROM bookings WHERE status='paid' AND end>=? ORDER BY start", [today()]) as $b) if (($n = next_payment($b)) && add_days(rest_date($b), -14) <= today()) $card($b, 'Moet nog ' . money($n['cents']) . ' betalen' . (rest_date($b) < today() ? '. Dat had al binnen moeten zijn.' : ', uiterlijk ' . fmt_date(rest_date($b), false) . '.'), 'Openen', $n['cents']);
    foreach (rows("SELECT * FROM bookings WHERE settled=0 AND ((status='paid' AND end<=?) OR status='cancelled') AND EXISTS(SELECT 1 FROM payments p WHERE p.booking_id=bookings.id AND p.status='paid') ORDER BY end", [today()]) as $b) $card($b, $b['status'] === 'paid' ? 'Is vertrokken. Betaal de borg terug.' : 'Heeft geannuleerd. Kijk of er geld terug moet.', 'Afhandelen');
    $x = ob_get_clean(); echo '<h2>Wat moet je doen?</h2>' . ($x !== '' ? "<ul class=\"cards\">$x</ul>" : '<p class="allok">Niets. Alles is bijgewerkt.</p>');
    echo '<p class="acts"><a class="btn" href="' . e($to('nieuw')) . '">Nieuwe boeking invoeren</a></p>';
    echo '<h2>Wie komt er?</h2>'; $r = rows("SELECT * FROM bookings WHERE status='paid' AND end>=? ORDER BY start", [today()]);
    if (!$r) echo '<p class="hint">Nog geen vaste boekingen.</p>';
    else { echo '<table class="list"><thead><tr><th>Wanneer</th><th>Huis</th><th>Gast</th><th>Betaald</th></tr></thead><tbody>'; foreach ($r as $b) echo '<tr><td>' . $range($b['start'], $b['end']) . '</td><td>' . $huis($b) . '</td><td><a href="' . e($to("boeking/{$b['id']}")) . '">' . e($b['name']) . '</a>, ' . ((int)$b['adults'] + (int)$b['children']) . ' pers.</td><td>' . (!in_array($b['source'], OWN, true) ? 'via ' . e($b['source']) : (($n = next_payment($b)) ? 'nog ' . e(money($n['cents'])) . ' voor ' . e(fmt_date($n['by'], false)) : 'alles')) . '</td></tr>'; echo '</tbody></table>'; }
    echo '<p><a href="' . e($to('oud')) . '">Oude en afgewezen boekingen</a></p>';
    $todo = [];
    if (setting('iban') === '') $todo[] = ['Vul je rekeningnummer in. Zonder kun je geen contract versturen.', 'instellingen/betalen'];
    if (setting('address') === '') $todo[] = ['Vul je adres in. Dat staat onder het contract.', 'instellingen/gegevens'];
    if (!stripe_on()) $todo[] = ['Koppel Stripe, dan kunnen gasten met iDEAL of Bancontact betalen.', 'instellingen/betalen'];
    elseif (str_contains(setting('stripe_key'), '_test_')) $todo[] = ['Stripe staat in de proefstand. Er komt nog geen echt geld binnen.', 'instellingen/betalen'];
    if (setting('key_code') === '' || setting('wifi_name') === '') $todo[] = ['Vul de code van het sleutelkluisje en de wifi in.', 'instellingen/sleutel'];
    if (!val("SELECT 1 FROM channels WHERE url<>''")) $todo[] = ['Koppel Airbnb en andere platforms, anders kun je dubbel geboekt worden.', 'koppelingen'];
    if (val("SELECT 1 FROM channels WHERE error<>''")) $todo[] = ['Een platform geeft een fout. Nieuwe boekingen van daar kun je nu missen.', 'koppelingen'];
    if (val('SELECT ok FROM mails ORDER BY id DESC LIMIT 1') === 0) $todo[] = ['De laatste mail is niet verstuurd. Kijk welke dat was.', 'instellingen/mails'];
    if (setting('backup_dir') !== '' && (int)setting('last_backup') < time() - 2 * 86400) $todo[] = ['De nachtelijke back-up werkt niet. Vraag iemand die er verstand van heeft.', ''];
    if (setting('live') !== '1') $todo[] = ['De site is nog verborgen voor Google.', 'instellingen/google'];
    if ($todo) { echo '<section class="todo"><h2>Nog regelen</h2><ul>'; foreach ($todo as [$m, $w]) echo '<li><a href="' . e($to($w)) . '">' . e($m) . '</a></li>'; echo '</ul></section>'; }
    $title = 'Hallo Koert'; break;

case 'oud':
    $r = rows("SELECT * FROM bookings WHERE status IN ('declined','expired','cancelled') OR (status='paid' AND end<?) ORDER BY start DESC LIMIT 200", [today()]);
    echo $r ? '<table class="list"><tbody>' : '<p class="hint">Geen boekingen.</p>'; foreach ($r as $b) echo '<tr><td>' . $range($b['start'], $b['end']) . '</td><td>' . $huis($b) . '</td><td><a href="' . e($to("boeking/{$b['id']}")) . '">' . e($b['name']) . '</a></td><td>' . e($b['status'] === 'paid' ? 'Geweest' : ST[$b['status']]) . '</td></tr>'; if ($r) echo '</tbody></table>';
    $title = 'Oude en afgewezen boekingen'; break;

case 'nieuw':
    $g = $post ? array_filter($_POST, 'is_scalar') : ['adults' => 2, 'children' => 0]; $bad = null;
    if ($post) {
        if (isset(HOUSES[$in('house')])) sync_all(60, $in('house'));
        $x = create_custom($in('house'), $in('from'), $in('to'), $cents($in('rent')), $g);
        if (isset($x['booking'])) { q('UPDATE bookings SET extra=? WHERE id=?', [mb_substr($in('extra'), 0, 1000), $x['booking']['id']]); $flash('De boeking staat erin. Kijk het contract na en verstuur het.', "boeking/{$x['booking']['id']}"); }
        $bad = $err_nl[$x['error']] ?? t('err.' . $x['error'], [], 'nl');
    }
    $f = fn(string $k) => e((string)($g[$k] ?? ''));
    echo '<p>Voor gasten die bellen of mailen, of die andere dagen komen dan zaterdag tot zaterdag. Er wordt nog niets verstuurd.</p><p class="hint">Boekt de gast via Airbnb of een andere site? Blokkeer die dagen dan in de <a href="' . e($to('agenda')) . '">agenda</a> en klik daar op Gast invullen.</p>' . ($bad ? '<p class="err" role="alert">' . e($bad) . '</p>' : '') . '<form method="post" class="form">' . csrf() . '<h2>Wie?</h2><label>Naam<input name="name" required value="' . $f('name') . '"></label><label>Mailadres<input type="email" name="email" required value="' . $f('email') . '"></label><label>Telefoon (mag leeg)<input name="phone" value="' . $f('phone') . '"></label><label>Taal van het contract en de mails<select name="lang">'; foreach (LANGS as $l => $n) echo '<option value="' . $l . '"' . (($g['lang'] ?? 'nl') === $l ? ' selected' : '') . '>' . e($n) . '</option>';
    echo '</select></label><h2>Waar en wanneer?</h2><label>Huis<select name="house">'; foreach (HOUSES as $h => $_) echo '<option value="' . $h . '"' . ((string)($g['house'] ?? '') === (string)$h ? ' selected' : '') . '>' . $h . ', ' . e(house_name((string)$h)) . '</option>';
    echo '</select></label><div class="grid"><label>Aankomst<input type="date" name="from" required min="' . today() . '" value="' . $f('from') . '"></label><label>Vertrek<input type="date" name="to" required value="' . $f('to') . '"></label><label>Volwassenen<input type="number" name="adults" min="1" max="7" required value="' . $f('adults') . '"></label><label>Kinderen<input type="number" name="children" min="0" max="6" value="' . $f('children') . '"></label></div><h2>Wat kost het?</h2><label>Huur voor het hele verblijf, in euro<input name="rent" inputmode="decimal" required value="' . $f('rent') . '"></label><p class="hint">Schoonmaak, toeristenbelasting en borg komen er vanzelf bij. Die kun je zo nog aanpassen.</p><label>Extra afspraak in het contract (mag leeg)<textarea name="extra" rows="3" placeholder="Mocht de derde persoon niet komen, dan krijgt u het teveel betaalde met de borg terug.">' . $f('extra') . '</textarea></label><button class="btn">Verder naar het contract</button></form>';
    $title = 'Nieuwe boeking'; break;

case 'gast':
    $k = row('SELECT k.*,c.name channel FROM blocks k LEFT JOIN channels c ON c.id=k.channel_id WHERE k.id=?', [$id]) ?? redirect($to('agenda')); $g = $post ? array_filter($_POST, 'is_scalar') : ['adults' => 2, 'children' => 0, 'via' => $k['label'] === 'Geblokkeerd' ? '' : $k['label']]; $bad = null; $f = fn(string $x) => e((string)($g[$x] ?? ''));
    if ($post) { $x = guest_from_block($id, $g); if (isset($x['booking'])) { $ok = mail_guest($x['booking'], 'complete'); $flash($x['booking']['email'] === '' ? 'De gast staat erin. Hieronder staat een bericht klaar voor in de chat.' : ($ok ? 'De gast staat erin en heeft een mail gekregen.' : 'De gast staat erin, maar de mail is niet verstuurd.'), "boeking/{$x['booking']['id']}", $x['booking']['email'] !== '' && !$ok); } $bad = $err_nl[$x['error']] ?? t('err.' . $x['error'], [], 'nl'); }
    echo '<p class="lead">' . plate($k['house']) . ' ' . e(house_name($k['house'])) . '<br>' . e($dag($k['start'])) . ' tot ' . e($dag($k['end'])) . ($k['channel'] ? '<br>via ' . e($k['channel']) : '') . '</p><p>Boekt deze gast via een andere site? Vul de gegevens hier in. De gast krijgt meteen een mail en daarna alles wat andere gasten ook krijgen: de nieuwsbrieven, de sleutel, de wifi en een bedankje. Geen mailadres? Laat het leeg, dan krijg je een bericht om in de chat van die site te plakken.</p>' . ($bad ? '<p class="err" role="alert">' . e($bad) . '</p>' : '') . '<form method="post" class="form">' . csrf();
    if (!$k['channel']) echo '<label>Via welke site?<input name="via" required placeholder="Airbnb" value="' . $f('via') . '"></label>';
    echo '<label>Naam<input name="name" required value="' . $f('name') . '"></label><label>Mailadres (mag leeg)<input type="email" name="email" value="' . $f('email') . '"></label><label>Telefoon (mag leeg)<input name="phone" value="' . $f('phone') . '"></label><label>Taal van de gast<select name="lang">'; foreach (LANGS as $l => $n) echo '<option value="' . $l . '"' . (($g['lang'] ?? 'nl') === $l ? ' selected' : '') . '>' . e($n) . '</option>';
    echo '</select></label><div class="grid"><label>Volwassenen<input type="number" name="adults" min="1" max="7" required value="' . $f('adults') . '"></label><label>Kinderen<input type="number" name="children" min="0" max="6" value="' . $f('children') . '"></label></div><button class="btn">Gast opslaan</button></form>';
    if (!$k['channel']) echo '<form method="post" style="margin-top:1.5rem" action="' . e($to('agenda')) . '">' . csrf() . '<button class="plain" name="del" value="' . $id . '" data-confirm="Deze dagen weer vrijgeven?">Blokkade weghalen</button></form>';
    $title = 'Gast invullen'; break;

case 'boeking':
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]) ?? redirect($to()); $own = in_array($b['source'], OWN, true);
    if ($post) {
        $do = $in('do'); $here = "boeking/$id";
        if ($do === 'note') { q('UPDATE bookings SET note=? WHERE id=?', [$in('note'), $id]); $flash('Notitie opgeslagen.', $here); }
        if ($do === 'wis' && !in_array($b['status'], ['requested', 'accepted', 'paid'], true)) {
            if (received($id) > 0 && !$b['settled']) $flash('Er staat nog geld van deze gast. Handel dat eerst af.', $here, true);
            q('DELETE FROM bookings WHERE id=?', [$id]); q('DELETE FROM mails WHERE rcpt=?', [$b['email']]); $flash('Boeking en gastgegevens gewist.', '');
        }
        if (in_array($do, ['offer', 'send'], true)) {
            $bad = update_offer($b, (int)$in('adults'), (int)$in('children'), $cents($in('rent')), $cents($in('cleaning')), $cents($in('borg')), $in('extra')); if ($bad) $flash($bad, $here, true);
            if ($do === 'offer') { if ($b['status'] === 'accepted') q('UPDATE bookings SET contract=? WHERE id=?', [make_contract(row('SELECT * FROM bookings WHERE id=?', [$id])), $id]); $flash('Aangepast. Kijk het contract hieronder na.', $here); }
            if ($b['status'] === 'accepted') { q('UPDATE bookings SET contract=?, expires=?, reminded=0 WHERE id=?', [make_contract(row('SELECT * FROM bookings WHERE id=?', [$id])), pay_until($b), $id]); $ok = mail_guest(row('SELECT * FROM bookings WHERE id=?', [$id]), 'accepted'); $flash($ok ? 'Het nieuwe contract is verstuurd.' : 'Het contract is aangepast, maar de mail is niet verstuurd.', $here, !$ok); }
            sync_all(60, $b['house']); $do = 'accepted';
        }
        if ($do === 'bank') { $c = $cents($in('amount')); $flash(($ok = $c > 0 && in_array($b['status'], ['accepted', 'paid'], true) && bank_payment($id, $c, $in('nonce'))) ? money($c) . ' genoteerd. De gast krijgt een mail als de boeking vast is of alles betaald is.' : 'Vul een bedrag in.', $here, !$ok); }
        if ($do === 'remind') { $ok = next_payment($b) && mail_guest($b, $b['status'] === 'accepted' ? 'accepted' : (rest_date($b) < today() ? 'late' : 'rest')); $flash($ok ? 'De herinnering is verstuurd.' : 'De mail is niet verstuurd.', $here, !$ok); }
        if ($do === 'check') { try { check_payments($id); $flash('Nagekeken bij Stripe.', $here); } catch (RuntimeException $x) { $flash($x->getMessage(), $here, true); } }
        if (in_array($do, ['refund', 'refund_bank'], true)) { $c = $cents($in('amount')); $bad = refund($b, $c, $in('nonce'), $do === 'refund', $in('reason')); $flash($bad ?? money($c) . ($do === 'refund' ? ' is teruggestort via Stripe.' : ' genoteerd als teruggestort.') . ' De gast krijgt een mail.', $here, $bad !== null); }
        if ($do === 'settle') { q('UPDATE bookings SET settled=1 WHERE id=?', [$id]); $flash('Afgehandeld.', $here); }
        $x = in_array($do, ['accepted', 'declined', 'cancelled'], true) ? set_status($id, $do, $own) : 'state';
        if ($do === 'cancelled' && $x === null) try { drop_open($id); } catch (RuntimeException $y) { error_log((string)$y); }
        $flash(match ($x) { null => ['accepted' => 'Het contract is verstuurd.', 'declined' => 'Afgewezen. De gast krijgt een mail.', 'cancelled' => $own ? 'Geannuleerd. De gast krijgt een mail.' : 'Geannuleerd. De gast krijgt van ons geen mail.'][$do], 'setup' => 'Vul eerst je rekeningnummer in bij Instellingen, Betalen.', 'taken' => 'Deze dagen zijn intussen bezet. Goedkeuren kan niet meer.', default => 'Dit kan nu niet.' }, $here, $x !== null);
    }
    $got = received($id); $due = next_payment($b); $st = $b['status']; $edit = !$b['signed'] && !$got && in_array($st, ['requested', 'expired', 'accepted'], true); $nonce = '<input type="hidden" name="nonce" value="' . bin2hex(random_bytes(8)) . '">';
    echo '<p class="lead">' . $huis($b) . '<br>' . e($dag($b['start'])) . ' tot ' . e($dag($b['end'])) . '<br>' . (int)$b['adults'] . ' volwassenen' . ((int)$b['children'] ? ' en ' . (int)$b['children'] . ' kinderen' : '') . '</p>';
    if ($own && in_array($st, ['requested', 'accepted', 'paid'], true)) {
        $step = $st === 'requested' ? 0 : ($st === 'accepted' ? ($b['signed'] ? 2 : 1) : (fully_paid($b) ? ($b['settled'] ? 5 : 4) : 3)); echo '<ol class="steps">';
        foreach (['Aanvraag', 'Contract akkoord', 'Aanbetaald', 'Alles betaald', 'Borg terug'] as $i => $n) echo '<li' . ($i < $step ? ' class="done"' : ($i === $step ? ' aria-current="step"' : '')) . '>' . $n . '</li>'; echo '</ol>';
    } else echo '<p><strong>' . e(ST[$st]) . '</strong>' . ($own ? '' : ', via ' . e($b['source'])) . '</p>';
    if ($b['message'] !== '') echo '<h2>Bericht van de gast</h2><blockquote>' . nl2br(e($b['message'])) . '</blockquote>';

    $lapse = $b['expires'] && !$got ? 'Is er op ' . e(fmt_date(date('Y-m-d', (int)$b['expires']))) . ' nog niets betaald, dan annuleert de site deze boeking vanzelf.' : '';
    echo '<section class="now"><h2>Wat nu?</h2>';
    if ($edit) {
        $l = array_column(json_decode($b['quote'], true), 'cents', 'k'); $rent = $l['rent'] ?? $l['rent_nights'] ?? 0;
        echo '<p>' . ($st === 'accepted' ? 'De gast heeft het contract, maar is nog niet akkoord. Je kunt het nog aanpassen en opnieuw versturen.' : 'Kijk of dit klopt. Het contract hieronder vult zich vanzelf. Wat rood is, hoort bij deze gast.') . '</p>';
        if ($b['expires']) echo '<p class="hint">' . ($st === 'accepted' ? $lapse : 'Beslis voor ' . date('j-n H:i', (int)$b['expires']) . ' uur, daarna komt de week weer vrij.') . '</p>';
        echo '<form method="post" class="form">' . csrf() . '<div class="grid"><label>Huur in euro<input name="rent" inputmode="decimal" value="' . e($eur($rent)) . '"></label><label>Schoonmaak<input name="cleaning" inputmode="decimal" value="' . e($eur($l['cleaning'] ?? 0)) . '"></label><label>Borg<input name="borg" inputmode="decimal" value="' . e($eur($b['borg'])) . '"></label><label>Volwassenen<input type="number" name="adults" min="1" max="7" value="' . (int)$b['adults'] . '"></label><label>Kinderen<input type="number" name="children" min="0" max="6" value="' . (int)$b['children'] . '"></label></div><label>Extra afspraak in het contract (mag leeg)<textarea name="extra" rows="2">' . e($b['extra']) . '</textarea></label><button class="plain" name="do" value="offer">Contract bijwerken</button><div class="contract prose">' . contract_preview($b) . '</div>';
        if ($b['lang'] !== 'nl') echo '<details class="item"><summary>Hetzelfde contract in het Nederlands</summary><div class="contract prose">' . contract_preview($b, 'nl') . '</div></details>';
        echo '<p class="acts"><button class="btn" name="do" value="send" data-confirm="Het contract nu naar ' . e($b['email']) . ' sturen?">' . ($st === 'accepted' ? 'Opnieuw versturen' : 'Goedkeuren en contract versturen') . '</button></p></form>';
    } elseif ($due && $b['end'] > today()) {
        echo '<p>' . ($st === 'accepted' ? e($b['signed_name'] ?: 'De gast') . ' is akkoord. We wachten op ' . e(money($due['cents'])) . '. ' . $lapse . ' Betaalt de gast met iDEAL, dan gaat dit vanzelf.' : 'De boeking staat vast. Er moet nog ' . e(money($due['cents'])) . ' binnenkomen, uiterlijk ' . e(fmt_date($due['by'])) . '. De gast krijgt een week van tevoren vanzelf een herinnering.') . '</p>';
    } elseif ($st === 'paid' && $b['end'] > today()) echo (platform_gone($b) ? '<p class="err">Deze boeking staat niet meer op deze dagen in de agenda van ' . e($b['source']) . '. Kijk daar na of hij is geannuleerd. Tot die tijd gaan er geen mails uit.</p>' : '') . '<p>' . ($own || $b['email'] !== '' ? 'Niets. ' : '') . ($own ? 'Alles is betaald en de gast heeft de sleutelinformatie.' : 'Het geld loopt via ' . e($b['source']) . '. ' . ($b['email'] !== '' ? 'De gast krijgt alle mails vanzelf.' : 'Kopieer dit bericht en plak het in de chat met de gast.') . '</p>' . ($b['email'] !== '' ? '<p>' : '<label>Bericht voor de gast<textarea id="bericht" rows="14" readonly>' . e(t('mail.arrive.body', guest_vars($b), $b['lang']) . "\n\n" . t('mail.sign', guest_vars($b), $b['lang'])) . '</textarea></label><p><button type="button" class="btn" data-copy="bericht">Kopieer</button>')) . '</p>';
    elseif ($got > 0 && !$b['settled']) {
        $txt = ''; $sum = 0;
        if ($st === 'cancelled') { $back = cancel_refund($b); $txt = t('refund.cancel', [], $b['lang']); echo '<p>De gast heeft ' . e(money($got)) . ' betaald. Volgens de regels in het contract krijgt hij of zij ' . e(money($back)) . ' terug. Je mag het bedrag aanpassen.</p>'; }
        else {
            $k = max(0, (int)($_GET['kwh'] ?? 0)); $w = max(0, (int)($_GET['wood'] ?? 0)); $o = $cents((string)(is_scalar($_GET['other'] ?? null) ? $_GET['other'] : '')); $why = clean_line((string)(is_scalar($_GET['why'] ?? null) ? $_GET['why'] : ''));
            $n = max(1, (int)round(nights($b['start'], $b['end']) / 7 * (int)setting('kwh_free'))); $xk = max(0, $k - $n); $ck = $xk * (int)setting('kwh'); $cw = $w * (int)setting('wood'); $back = max(0, $got - (int)$b['total'] - $ck - $cw - $o);
            $names = array_map('trim', explode('|', t('refund.lines', ['kwh' => $xk, 'wood' => $w, 'why' => $why ?: '-'], $b['lang']))); $m = fn(int $c) => money($c, $b['lang']);
            $txt = $names[0] . ': ' . $m((int)$b['borg']); foreach ([[1, $ck], [2, $cw], [3, $o]] as [$i, $c]) if ($c) $txt .= "\n" . ($names[$i] ?? '') . ': - ' . $m($c);
            if ($due) echo '<p class="err">Van de huur en borg is ' . e(money($due['cents'])) . ' nooit binnengekomen. Dat is hieronder al van het bedrag af.</p>'; echo '<p>De gast is vertrokken. Vul in wat er van de borg af moet. Niets? Laat het leeg.</p><form class="form" method="get"><div class="grid"><label>Stroom verbruikt, in kWh<input type="number" min="0" name="kwh" value="' . ($k ?: '') . '"></label><label>Extra manden hout<input type="number" min="0" name="wood" value="' . ($w ?: '') . '"></label><label>Schade of extra schoonmaak, in euro<input name="other" inputmode="decimal" value="' . ($o ? e($eur($o)) : '') . '"></label><label>Waarvoor?<input name="why" value="' . e($why) . '"></label></div><p class="hint">Bij dit verblijf zijn ' . $n . ' kWh inbegrepen.</p><button class="plain">Uitrekenen</button></form>';
        }
        $can = setting('stripe_key') !== '' && $back > 0 && stripe_refundable($id, $back) !== null;
        echo '<form method="post" class="form refund">' . csrf() . $nonce . '<label>Terug naar de gast, in euro<input name="amount" inputmode="decimal" value="' . e($eur($back)) . '"></label><label>Uitleg in de mail<textarea name="reason" rows="4">' . e($txt) . '</textarea></label>' . ($can ? '<p class="hint">Staat er te weinig op je saldo bij Stripe, dan moet je daar eerst geld bijzetten.</p>' : '') . '<p class="acts">' . ($can ? '<button class="btn" name="do" value="refund" data-confirm="Dit bedrag nu terugstorten? Dat kun je niet terugdraaien.">Terugstorten via Stripe</button> ' : '') . '<button class="' . ($can ? 'plain' : 'btn') . '" name="do" value="refund_bank" data-confirm="Heb je dit bedrag echt zelf overgemaakt? De gast krijgt een mail.">Ik heb het zelf overgemaakt</button> <button class="plain" name="do" value="settle" data-confirm="Afsluiten zonder iets terug te betalen?">Er gaat niets terug</button></p></form>';
    } else echo '<p>Niets. Dit is afgehandeld.</p>';
    if (in_array($st, ['accepted', 'paid'], true) && $due) echo '<p>Staat het geld op je bankrekening?</p><form method="post" class="row">' . csrf() . $nonce . '<label>Bedrag in euro<input name="amount" inputmode="decimal" value="' . e($eur($due['cents'])) . '"></label><button class="btn" name="do" value="bank">Geld is binnen</button></form><form method="post">' . csrf() . '<button class="plain" name="do" value="remind">Stuur een herinnering</button>' . (val("SELECT 1 FROM payments WHERE booking_id=? AND status='open'", [$id]) ? ' <button class="plain" name="do" value="check">Kijk of er via Stripe betaald is</button>' : '') . '</form>';
    if ($st === 'requested') echo '<form method="post">' . csrf() . '<button class="plain" name="do" value="declined" data-confirm="De aanvraag afwijzen? De gast krijgt een mail.">Afwijzen</button></form>';
    if (in_array($st, ['accepted', 'paid'], true) && $b['end'] > today()) echo '<form method="post">' . csrf() . '<button class="plain" name="do" value="cancelled" data-confirm="Deze boeking echt annuleren? ' . ($own ? 'De gast krijgt een mail en de week komt weer vrij.' : 'Zeg het zelf tegen de gast, via ' . e($b['source']) . '.') . '">Boeking annuleren</button></form>';
    echo '</section>';

    echo '<h2>Gast</h2><p>' . ($b['email'] !== '' ? '<a href="mailto:' . e($b['email']) . '">' . e($b['email']) . '</a>' : 'Geen mailadres') . ($b['phone'] !== '' ? '<br><a href="tel:' . e(preg_replace('/[^+\d]/', '', $b['phone'])) . '">' . e($b['phone']) . '</a>' : '') . '<br>Taal: ' . e(LANGS[$b['lang']]) . '<br><a href="' . e(url("{$b['lang']}/b/{$b['token']}")) . '" target="_blank" rel="noopener">Bekijk wat de gast ziet</a></p>';
    if (!$edit && $own) { echo '<h2>Geld</h2>' . quote_html(['lines' => json_decode($b['quote'], true), 'total' => (int)$b['total'], 'down' => (int)$b['down'], 'borg' => (int)$b['borg']]); $r = rows("SELECT * FROM payments WHERE booking_id=? AND status='paid' ORDER BY paid", [$id]);
        if ($r) { echo '<table class="list"><tbody>'; foreach ($r as $x) echo '<tr><td>' . date('j-n-Y', (int)$x['paid']) . '</td><td>' . ($x['kind'] === 'refund' ? 'Terugbetaald' : 'Ontvangen') . ($x['method'] === 'stripe' ? ' via Stripe' : ' via de bank') . '</td><td>' . e(money((int)$x['cents'])) . '</td></tr>'; echo '</tbody></table>'; } }
    if ($b['contract'] !== '' && !$edit) echo '<details class="item"><summary>Contract' . ($b['signed'] ? ', akkoord op ' . date('j-n-Y H:i', (int)$b['signed']) . ' door ' . e($b['signed_name']) : '') . '</summary><div class="contract prose">' . rich($b['contract']) . '</div></details>';
    echo '<p>Kenmerk: <strong>' . e(booking_ref($b)) . '</strong></p><form method="post" class="form">' . csrf() . '<label>Notitie, alleen voor jou<textarea name="note" rows="3">' . e($b['note']) . '</textarea></label><button class="plain" name="do" value="note">Notitie opslaan</button></form>';
    if (in_array($st, ['declined', 'cancelled', 'expired'], true)) echo '<form method="post">' . csrf() . '<button class="plain" name="do" value="wis" data-confirm="Alle gegevens van deze gast wissen?">Gegevens van deze gast wissen</button></form>';
    $title = $b['name']; break;

case 'agenda':
    if ($post) {
        if ($del = (int)$in('del')) { q('DELETE FROM blocks WHERE id=? AND channel_id IS NULL', [$del]); $flash('Blokkade weggehaald.', 'agenda'); }
        $h = $in('house'); $a = $in('from'); $z = $in('to');
        if (!isset(HOUSES[$h]) || !valid_date($a) || !valid_date($z) || $z <= $a) $flash('Kies een begin en een later einde.', 'agenda', true);
        if (!is_free($h, $a, $z)) $flash('In die periode is het huis al bezet.', 'agenda', true);
        q('INSERT INTO blocks(house,start,end,label) VALUES(?,?,?,?)', [$h, $a, $z, clean_line($in('label')) ?: 'Geblokkeerd']);
        $in('do') === 'gast' ? $flash('De dagen zijn bezet. Vul nu de gast in.', 'gast/' . (int)db()->lastInsertId()) : $flash('Periode geblokkeerd.', 'agenda');
    }
    echo '<p>Ga je zelf naar een huis, of boekt er een gast via een andere site? Kies de dagen.</p><form method="post" class="row">' . csrf() . '<label>Huis<select name="house"><option>26</option><option>28</option></select></label><label>Van<input type="date" name="from" required></label><label>Tot (vertrekdag)<input type="date" name="to" required></label><label>Reden of site<input name="label" placeholder="Eigen gebruik, Airbnb"></label><button class="btn">Alleen blokkeren</button> <button class="btn" name="do" value="gast">Blokkeren en gast invullen</button></form>';
    echo '<p class="hint">De iCal-links van deze agenda staan bij <a href="' . e($to('koppelingen')) . '">Instellingen, Andere platforms</a>.</p>';
    $occ = []; $z = (new DateTimeImmutable('first day of this month'))->modify('+12 months')->format('Y-m-d'); $first = date('Y-m-01');
    foreach (rows("SELECT id,house,start,end,name label,status st FROM bookings WHERE start<? AND end>? AND status IN " . HOLDING . " UNION ALL SELECT -k.id,k.house,k.start,k.end,COALESCE(c.name,k.label),'block' FROM blocks k LEFT JOIN channels c ON c.id=k.channel_id WHERE k.start<? AND k.end>? AND " . NO_GUEST, [$z, $first, $z, $first]) as $x) for ($d = max($x['start'], $first); $d < min($x['end'], $z); $d = add_days($d, 1)) $occ[$x['house']][$d] = $x;
    $cal = '<p class="legend"><span><i class="k paid"></i> Vast</span><span><i class="k accepted"></i> Wacht op betaling</span><span><i class="k requested"></i> Aanvraag</span><span><i class="k block"></i> Geblokkeerd of ander platform</span></p><p class="hint">Tik op een bezette dag om de gast te bekijken of in te vullen.</p><div class="cals">';
    for ($m = new DateTimeImmutable($first); $m->format('Y-m-d') < $z; $m = $m->modify('+1 month')) {
        $cal .= '<section><h3>' . e(ucfirst(month_name($m->format('Y-m-d'))) . $m->format(' Y')) . '</h3><table class="cal"><thead><tr>'; foreach (['ma', 'di', 'wo', 'do', 'vr', 'za', 'zo'] as $n) $cal .= "<th scope=\"col\">$n</th>"; $cal .= '</tr></thead><tbody><tr>' . str_repeat('<td></td>', (int)$m->format('N') - 1);
        for ($i = 1, $n = (int)$m->format('t'); $i <= $n; $i++) { $d = $m->format('Y-m-') . sprintf('%02d', $i); $cal .= '<td' . ($d === today() ? ' class="today"' : '') . "><b>$i</b>";
            foreach (HOUSES as $h => $_) { $x = $occ[(string)$h][$d] ?? null; $cal .= !$x ? '<span class="k free">' . $h . '</span>' : ($x['id'] > 0 || $x['end'] > today() ? '<a class="k ' . $x['st'] . '" href="' . e($to($x['id'] > 0 ? "boeking/{$x['id']}" : 'gast/' . -$x['id'])) . '" title="' . e($x['label']) . '">' . $h . '</a>' : '<span class="k block" title="' . e($x['label']) . '">' . $h . '</span>'); }
            $cal .= '</td>' . ((int)date('N', strtotime($d)) === 7 && $i < $n ? '</tr><tr>' : ''); }
        $cal .= '</tr></tbody></table></section>';
    }
    echo '<h2>Overzicht</h2>' . $cal . '</div>';
    foreach (HOUSES as $h => $_) {
        echo '<h2>' . plate((string)$h) . ' ' . e(house_name((string)$h)) . '</h2>';
        $r = rows("SELECT start,end,name label,status,id bid,NULL kid,NULL ch FROM bookings WHERE house=? AND end>=? AND status IN " . HOLDING . " UNION ALL SELECT k.start,k.end,k.label,'',NULL,k.id,c.name FROM blocks k LEFT JOIN channels c ON c.id=k.channel_id WHERE k.house=? AND k.end>=? AND " . NO_GUEST . " ORDER BY 1", [(string)$h, today(), (string)$h, today()]);
        if (!$r) { echo '<p class="hint">Alles is nog vrij.</p>'; continue; }
        echo '<table class="list"><tbody>'; foreach ($r as $x) echo '<tr><td>' . $range($x['start'], $x['end']) . '</td><td>' . ($x['bid'] ? '<a href="' . e($to("boeking/{$x['bid']}")) . '">' . e($x['label']) . '</a>' : e($x['label'])) . '</td><td>' . e($x['bid'] ? ST[$x['status']] : ($x['ch'] ?? 'Zelf geblokkeerd')) . '</td><td>' . ($x['kid'] && !$x['ch'] ? '<form method="post">' . csrf() . '<button class="plain" name="del" value="' . $x['kid'] . '">Weghalen</button></form>' : '') . ($x['kid'] && $x['end'] > today() ? ' <a href="' . e($to("gast/{$x['kid']}")) . '">Gast invullen</a>' : '') . '</td></tr>'; echo '</tbody></table>';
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

case 'site':
    echo '<p>Wat wil je aanpassen? Je ziet het meteen op de website.</p><div class="tiles">';
    foreach ([['teksten', 'Teksten', 'Alles wat er op de site staat, in vier talen'], ['fotos', "Foto's", 'Toevoegen, weghalen en de volgorde'], ['vragen', 'Vragen en antwoorden', 'De pagina met veelgestelde vragen'], ['reviews', 'Reviews', 'Wat gasten schrijven'], ['teksten/contract/nl', 'Contract', 'De vaste tekst van het contract'], ['teksten/mail/nl', 'Mails aan gasten', 'De mails die vanzelf worden verstuurd']] as [$u, $n, $x]) echo '<a href="' . e($to($u)) . '"><strong>' . e($n) . '</strong><span>' . e($x) . '</span></a>';
    echo '</div>'; $title = 'Website aanpassen'; break;

case 'teksten':
    $all = array_replace(...array_values(GROUPS)); $g = isset($all[$seg[2] ?? '']) ? $seg[2] : 'hero'; $l = isset(LANGS[$seg[3] ?? '']) ? $seg[3] : 'nl'; $def = default_texts($l); $find = trim((string)(is_string($_GET['zoek'] ?? null) ? $_GET['zoek'] : ''));
    $keys = array_filter(array_map('strval', array_keys(default_texts('nl'))), fn($k) => $find !== '' ? mb_stripos(t($k, [], $l), $find) !== false : explode('.', $k)[0] === $g);
    if ($post) {
        foreach ((array)($_POST['t'] ?? []) as $k => $v) { $k = (string)$k; if (!is_string($v) || !isset($def[$k])) continue; $v = trim(str_replace("\r\n", "\n", $v));
            $v === '' || $v === $def[$k] ? q('DELETE FROM texts WHERE lang=? AND k=?', [$l, $k]) : q('INSERT INTO texts VALUES(?,?,?) ON CONFLICT(lang,k) DO UPDATE SET v=excluded.v', [$l, $k, $v]); }
        $flash('Opgeslagen. Het staat nu op de site.', "teksten/$g/$l" . ($find !== '' ? '?zoek=' . rawurlencode($find) : ''));
    }
    $name = ['title' => 'Kop', 'head' => 'Grote kop in de mail', 't' => 'Tekst', 'body' => 'Tekst', 'subject' => 'Onderwerp van de mail', 'intro' => 'Inleiding', 'cta' => 'Knop of link', 'facts' => 'Lijst "Wat er is"', 'rooms' => 'Kamer voor kamer', 'know' => 'Goed om te weten', 'beds' => 'Bedden', 'name' => 'Naam'];
    $where = ['mail' => ['requested' => 'Aanvraag ontvangen', 'accepted' => 'Contract', 'paid' => 'Aanbetaling binnen', 'complete' => 'Alles betaald', 'rest' => 'Herinnering restbedrag', 'late' => 'Te laat met betalen', 'refund' => 'Geld terug', 'btn' => 'Knop', 'sleeps' => 'Nachtjes slapen', 'fun' => 'Vooruitblik onderaan (titel | zin | pagina)', 'in' => 'Aankomst', 'out' => 'Vertrek', 'photo' => 'Omschrijving van de foto', 'arrive' => 'Drie dagen voor aankomst', 'after' => 'Na vertrek', 'unpaid' => 'Vervallen, niet betaald', 'declined' => 'Afgewezen', 'cancelled' => 'Geannuleerd', 'sign' => 'Ondertekening'], 'story' => ['1' => 'Zes weken voor aankomst', '2' => 'Vier weken voor aankomst', '3' => 'Twee weken voor aankomst', '4' => 'Dag na aankomst', '5' => 'Vier dagen na aankomst', 'off' => 'Afmelden', 'link' => 'Link onder de nieuwsbrief', 'btn' => 'Knop', 'done' => 'Na het afmelden'], 'house' => ['26' => 'Rivierhuis', '28' => 'Vissershuis'], 'guide' => ['26' => 'Rivierhuis', '28' => 'Vissershuis', 'common' => 'Beide huizen'], 'cmp' => ['26' => 'Rivierhuis', '28' => 'Vissershuis']];
    $label = function (string $k) use ($name, $where, $all, $find): string { $p = explode('.', $k); $x = []; if ($find !== '') $x[] = $all[$p[0]] ?? ''; foreach (array_slice($p, 1) as $y) if (isset($where[$p[0]][$y])) $x[] = $where[$p[0]][$y]; $z = $name[end($p)] ?? ''; if ($z !== '' && !in_array($z, $x, true)) $x[] = $z; return implode(', ', array_filter($x)) ?: 'Tekst'; };
    echo '<form method="get" class="row findtext"><label>Zoek een zin die je op de site ziet<input type="search" name="zoek" value="' . e($find) . '" placeholder="bijvoorbeeld: voeten in het water"></label><button class="btn">Zoeken</button></form>';
    echo '<nav class="tabs" aria-label="Taal">'; foreach (LANGS as $x => $n) echo '<a href="' . e($to("teksten/$g/$x") . ($find !== '' ? '?zoek=' . rawurlencode($find) : '')) . '"' . ($x === $l ? ' aria-current="true"' : '') . '>' . e($n) . '</a>'; echo '</nav><div class="split"><nav class="side" aria-label="Onderdeel">'; foreach (GROUPS as $head => $gs) { echo '<h2>' . e($head) . '</h2>'; foreach ($gs as $x => $n) echo '<a href="' . e($to("teksten/$x/$l")) . '"' . ((string)$x === (string)$g && $find === '' ? ' aria-current="true"' : '') . '>' . e($n) . '</a>'; }
    echo '</nav><form method="post" data-guard>' . csrf();
    if (!$keys) echo '<p>Niets gevonden. Probeer één woord uit de zin.</p>';
    echo '<details class="item"><summary>Hoe werkt dit?</summary><ul><li>Verander de tekst en klik onderaan op Opslaan.</li><li>Sla een regel over voor een nieuwe alinea. Begin met een streepje voor een lijst.</li><li>Woorden tussen { en } laat je staan. Daar komt vanzelf de naam, datum of prijs.</li><li>Iets fout gegaan? Maak het vak leeg en sla op. Dan komt de eerste tekst terug.</li><li>Pas je een taal aan, denk dan ook aan de andere drie.</li></ul></details>';
    if ($g === 'contract' && $find === '') echo '<p>Dit is de vaste tekst. Naam, data en bedragen vult de site per gast in. Contracten die al verstuurd zijn, veranderen niet mee.</p>';
    if ($g === 'story' && $find === '') echo '<p>Deze verhalen gaan vanzelf naar gasten van wie we een mailadres hebben en die betaald hebben, ook als ze via een andere site boeken. Een regel met "foto: naam | onderschrift" is een foto. Twee hekjes en een spatie maken een tussenkop. Wil je een verhaal niet versturen? Zet dan alleen een streepje in het tekstvak.</p>';
    foreach ($keys as $k) { $v = t($k, [], $l); echo '<label title="' . e($k) . '">' . e($label($k)) . ($l !== 'nl' ? '<small class="ref">' . nl2br(e(t($k, [], 'nl'))) . '</small>' : '') . '<textarea name="t[' . e($k) . ']" rows="' . min(24, max(1, substr_count($v, "\n") + 1 + intdiv(mb_strlen($v), 80))) . '">' . e($v) . '</textarea></label>'; }
    echo '<p class="save"><button class="btn">Opslaan</button></p></form></div>'; $title = $find !== '' ? 'Teksten met "' . $find . '"' : 'Teksten: ' . $all[$g]; break;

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
        echo '<label class="num">Plek in de lijst<input type="number" name="sort" value="' . (int)$x['sort'] . '"></label><button class="btn">Vraag opslaan</button> ' . ($x['id'] ? '<button class="plain" name="del" value="' . $x['id'] . '" formnovalidate data-confirm="Echt verwijderen?">Verwijderen</button>' : '') . '</form></details>'; }
    $title = 'Vragen'; break;

case 'reviews':
    if ($post) {
        if ($del = (int)$in('del')) { q('DELETE FROM reviews WHERE id=?', [$del]); $flash('Review verwijderd.', 'reviews'); }
        if ($in('name') === '' || $in('body') === '' || !valid_date($in('date'))) $flash('Vul naam, datum en tekst in.', 'reviews', true);
        $tr = []; foreach (array_slice(LANGS, 1) as $l => $_) if (($x = trim(str_replace("\r\n", "\n", (string)($_POST['tr'][$l] ?? '')))) !== '') $tr[$l] = $x;
        $v = [clean_line($in('name')), $in('date'), $in('body'), isset($_POST['visible']) ? 1 : 0, (int)$in('sort'), json_encode($tr ?: (object)[], JSON_UNESCAPED_UNICODE)];
        ($f = (int)$in('id')) ? q('UPDATE reviews SET name=?,date=?,body=?,visible=?,sort=?,tr=? WHERE id=?', [...$v, $f]) : q('INSERT INTO reviews(name,date,body,visible,sort,tr) VALUES(?,?,?,?,?,?)', $v); $flash('Review opgeslagen.', 'reviews');
    }
    echo '<p>De eerste vier staan op de voorpagina. Neem reviews letterlijk over en verzin ze nooit: nepreviews zijn in de EU verboden.</p><p>Vertaal zo letterlijk mogelijk, ook de minpunten. Zonder vertaling zien buitenlandse gasten het Nederlands. Verander je de tekst, pas dan ook de vertalingen aan.</p>';
    $r = rows('SELECT * FROM reviews ORDER BY sort,id'); $r[] = ['id' => 0, 'name' => '', 'date' => today(), 'body' => '', 'visible' => 1, 'sort' => count($r), 'tr' => '{}'];
    $tr = function (array $x) { $h = ''; $d = json_decode($x['tr'], true) ?: []; foreach (array_slice(LANGS, 1) as $l => $n) $h .= '<label>Vertaling ' . e($n) . ' (mag leeg)<textarea name="tr[' . $l . ']" rows="4">' . e($d[$l] ?? '') . '</textarea></label>'; return $h; };
    foreach ($r as $x) echo '<details class="item"><summary>' . e($x['name'] ?: 'Nieuwe review toevoegen') . '</summary><form method="post">' . csrf() . '<input type="hidden" name="id" value="' . $x['id'] . '"><label>Naam<input name="name" value="' . e($x['name']) . '"></label><label>Datum<input type="date" name="date" value="' . e($x['date']) . '"></label><label>Tekst<textarea name="body" rows="5">' . e($x['body']) . '</textarea></label>' . $tr($x) . '<label class="num">Volgorde<input type="number" name="sort" value="' . (int)$x['sort'] . '"></label><label class="check"><input type="checkbox" name="visible"' . ($x['visible'] ? ' checked' : '') . '> Tonen op de site</label><button class="btn">Review opslaan</button> ' . ($x['id'] ? '<button class="plain" name="del" value="' . $x['id'] . '" formnovalidate data-confirm="Echt verwijderen?">Verwijderen</button>' : '') . '</form></details>';
    $title = 'Reviews'; break;

case 'fotos':
    if ($post) {
        if ($del = (int)$in('del')) { $p = row('SELECT * FROM photos WHERE id=?', [$del]); q('DELETE FROM photos WHERE id=?', [$del]); if ($p && str_starts_with($p['file'], 'uploads/')) foreach ([720, 1800] as $w) @unlink(ROOT . "/public/{$p['file']}-$w.webp"); $flash('Foto verwijderd.', 'fotos'); }
        if ($f = (int)$in('id')) { $a = []; foreach (LANGS as $l => $_) $a[$l] = clean_line((string)($_POST['alt'][$l] ?? ''), 200); q('UPDATE photos SET alt=?,sort=? WHERE id=?', [json_encode($a, JSON_UNESCAPED_UNICODE), (int)$in('sort'), $f]); $flash('Foto opgeslagen.', 'fotos'); }
        if (isset(HOUSES[$in('house')])) { $bad = []; $n = 0; foreach ((array)($_FILES['f']['tmp_name'] ?? []) as $i => $tmp) { if (($_FILES['f']['error'][$i] ?? 1) !== UPLOAD_ERR_OK) { $bad[] = 'Een foto was te groot voor de server.'; continue; } ($m = save_photo($tmp, $in('house'))) ? $bad[] = $m : $n++; } $flash("$n foto's toegevoegd. " . implode(' ', array_unique($bad)), 'fotos', (bool)$bad); }
        $flash('Er is niets geüpload. Misschien was het bestand te groot.', 'fotos', true);
    }
    echo '<p>De eerste foto staat bovenaan de huispagina, de eerste twee staan op de voorpagina, met een vaste derde erbij. Gebruik alleen foto\'s die van jou zijn.</p><form method="post" enctype="multipart/form-data" class="row">' . csrf() . '<label>Huis<select name="house"><option>26</option><option>28</option></select></label><label>Foto\'s<input type="file" name="f[]" accept="image/jpeg,image/png,image/webp" multiple required></label><button class="btn">Foto\'s toevoegen</button></form>';
    foreach (HOUSES as $h => $_) { echo '<h2>' . plate((string)$h) . ' ' . e(house_name((string)$h)) . '</h2><div class="thumbs">'; foreach (photos((string)$h) as $p) { echo '<form method="post"><img src="' . e(url($p['file'] . '-720.webp')) . '" alt="" loading="lazy">' . csrf() . '<input type="hidden" name="id" value="' . $p['id'] . '">'; echo '<details><summary>Omschrijving</summary>'; foreach (LANGS as $l => $n) echo '<label>' . e($n) . '<input name="alt[' . $l . ']" value="' . e($p['alt_all'][$l] ?? '') . '"></label>'; echo '</details>'; echo '<label>Plek in de rij<input type="number" name="sort" value="' . (int)$p['sort'] . '"></label><button class="plain">Opslaan</button> <button class="plain" name="del" value="' . $p['id'] . '" data-confirm="Deze foto echt weghalen?">Weghalen</button></form>'; } echo '</div>'; }
    $title = "Foto's"; break;

case 'koppelingen':
    if ($post) {
        $c = (int)$in('id');
        switch ($in('do')) {
            case 'add': $u = str_replace('webcal://', 'https://', $in('url')); if (!isset(HOUSES[$in('house')]) || $in('name') === '') $flash('Kies een huis en vul de naam van het platform in.', 'koppelingen', true); if ($u !== '' && !preg_match('#^https?://#', $u)) $flash('De iCal-link moet met https:// beginnen.', 'koppelingen', true);
                q('INSERT INTO channels(house,name,url,token) VALUES(?,?,?,?)', [$in('house'), clean_line($in('name'), 60), $u, bin2hex(random_bytes(16))]); $n = row('SELECT * FROM channels WHERE id=?', [(int)db()->lastInsertId()]); $ok = sync_channel($n); $flash($ok ? 'Platform toegevoegd.' : 'Platform toegevoegd, maar ophalen lukte niet. Zie hieronder.', 'koppelingen', !$ok);
            case 'url': $u = str_replace('webcal://', 'https://', $in('url')); if ($u !== '' && !preg_match('#^https?://#', $u)) $flash('De iCal-link moet met https:// beginnen.', 'koppelingen', true); q("UPDATE channels SET url=?,error='' WHERE id=?", [$u, $c]); $n = row('SELECT * FROM channels WHERE id=?', [$c]); $ok = $n && sync_channel($n); $flash($ok ? 'Opgeslagen.' : 'Opgeslagen, maar ophalen lukte niet.', 'koppelingen', !$ok);
            case 'del': q('UPDATE bookings SET channel_id=NULL WHERE channel_id=?', [$c]); q('DELETE FROM channels WHERE id=?', [$c]); $flash('Platform en de blokkades daarvan zijn weggehaald.', 'koppelingen');
            case 'sync': sync_all(); $bad = val("SELECT 1 FROM channels WHERE error<>''"); $flash($bad ? 'Niet alles kon worden opgehaald.' : 'Alle agenda\'s zijn bijgewerkt.', 'koppelingen', (bool)$bad);
            case 'key': $k = 'vz_' . bin2hex(random_bytes(24)); q('INSERT INTO api_keys(name,hash,created) VALUES(?,?,?)', [clean_line($in('name', 'API'), 60) ?: 'API', hash('sha256', $k), time()]); $flash("Je nieuwe sleutel, bewaar hem nu want je ziet hem maar één keer: $k", 'koppelingen');
            case 'delkey': q('DELETE FROM api_keys WHERE id=?', [$c]); $flash('Sleutel ingetrokken.', 'koppelingen');
        }
        redirect($to('koppelingen'));
    }
    echo '<h2>Link naar onze agenda (iCal)</h2><p>Hiermee ziet een andere agenda, bijvoorbeeld op je telefoon, welke dagen bezet zijn. Zonder namen van gasten.</p>';
    foreach (HOUSES as $h => $_) echo '<div class="row"><label>Huis ' . $h . ', ' . e(house_name((string)$h)) . '<input readonly id="ical' . $h . '" value="' . e(abs_url('ical/' . ical_token((string)$h) . '.ics')) . '"></label><button type="button" class="plain" data-copy="ical' . $h . '">Kopieer</button></div>';
    echo '<h2>Airbnb, Booking.com en andere platforms</h2>';
    echo '<p>Zo weten Airbnb, Booking.com en deze site van elkaar welke dagen bezet zijn. Je doet dit één keer per huis en per platform:</p><ol class="uitleg"><li>Zoek bij het platform in de agenda naar "agenda exporteren" of "iCal". Kopieer die link.</li><li>Vul hieronder het huis en de naam in, plak de link en klik op Toevoegen.</li><li>Je krijgt een link van ons terug. Plak die bij het platform onder "agenda importeren".</li></ol><p>De site kijkt elk kwartier. Platforms doen er soms uren over, dus een kleine kans op een dubbele boeking blijft.</p>';
    foreach (rows('SELECT * FROM channels ORDER BY house,name') as $c) echo '<section class="chan"><h2>' . plate($c['house']) . ' ' . e($c['name']) . '</h2>' . ($c['error'] ? '<p class="err">' . e($c['error']) . '</p>' : '') . '<p class="hint">' . ($c['last_ok'] ? 'Laatst gelukt: ' . date('j-n-Y H:i', (int)$c['last_ok']) . ', ' . (int)val('SELECT COUNT(*) FROM blocks WHERE channel_id=?', [$c['id']]) . ' bezette periodes' : 'Nog niets opgehaald') . '</p><form method="post">' . csrf() . '<input type="hidden" name="id" value="' . $c['id'] . '"><label>iCal-link van ' . e($c['name']) . '<input name="url" value="' . e($c['url']) . '"></label><label>Deze link zet je bij ' . e($c['name']) . '<input readonly value="' . e(abs_url("ical/{$c['token']}.ics")) . '"></label><button class="plain" name="do" value="url">Opslaan en ophalen</button> <button class="plain" name="do" value="del" data-confirm="Dit platform en de bezette dagen daarvan weghalen?">Platform weghalen</button></form></section>';
    echo '<h2>Platform toevoegen</h2><form method="post" class="row">' . csrf() . '<label>Huis<select name="house"><option>26</option><option>28</option></select></label><label>Naam<input name="name" required placeholder="Airbnb"></label><label>iCal-link (mag later)<input name="url" placeholder="https://"></label><button class="btn" name="do" value="add">Toevoegen</button></form><form method="post">' . csrf() . '<button class="plain" name="do" value="sync">Alles nu ophalen</button></form>';
    echo '<details class="item"><summary>Voor de techneut: API</summary><p>Voor een channelmanager of eigen koppeling. De uitleg staat in <code>API.md</code>. Met een sleutel kun je gastgegevens lezen, dus geef hem alleen aan wie je vertrouwt.</p>';
    foreach (rows('SELECT * FROM api_keys') as $k) echo '<form method="post" class="line">' . csrf() . '<input type="hidden" name="id" value="' . $k['id'] . '">' . e($k['name']) . ', ' . ($k['used'] ? 'laatst gebruikt op ' . date('j-n-Y', (int)$k['used']) : 'nog niet gebruikt') . ' <button class="plain" name="do" value="delkey" data-confirm="Deze sleutel intrekken?">Intrekken</button></form>';
    echo '<form method="post" class="row">' . csrf() . '<label>Waarvoor?<input name="name" required></label><button class="plain" name="do" value="key">Sleutel maken</button></form></details>';
    $title = 'Andere platforms'; break;

case 'instellingen':
    $T = [ // sleutel => [naam, soort]
        'betalen' => ['Betalen', 'Je rekeningnummer en Stripe', ['iban' => ['Rekeningnummer (IBAN)', 'iban'], 'iban_name' => ['Naam bij die rekening', 'text'], 'bic' => ['BIC van je bank, voor gasten uit het buitenland', 'text'], 'down_pct' => ['Aanbetaling, in procenten', 'int'], 'pay_days' => ['Niets betaald? Dan vervalt de boeking na zoveel dagen', 'int'], 'rest_weeks' => ['De rest betalen gasten zoveel weken voor aankomst', 'int']]],
        'bedragen' => ['Bedragen', 'Schoonmaak, borg, linnen, stroom en hout', ['cleaning' => ['Schoonmaak', 'eur'], 'borg' => ['Borg', 'eur'], 'borg_heating' => ['Extra borg per week in de stooktijd', 'eur'], 'tax' => ['Toeristenbelasting per volwassene per nacht', 'eur'], 'extra_adult' => ['Extra volwassene per week', 'eur'], 'extra_child' => ['Extra kind per week', 'eur'], 'dog' => ['Hond per week', 'eur'], 'sheets_single' => ['Lakens eenpersoonsbed', 'eur'], 'sheets_double' => ['Lakens tweepersoonsbed', 'eur'], 'kitchen' => ['Keukendoeken', 'eur'], 'towels' => ['Handdoeken per persoon', 'eur'], 'kwh_free' => ['Stroom inbegrepen, kWh per week', 'int'], 'kwh' => ['Extra stroom, per kWh', 'eur'], 'wood' => ['Extra mand hout', 'eur'], 'solo_price' => ['Weekprijs voor wie alleen komt', 'eur'], 'solo_max' => ['Die prijs geldt in weken met een weekprijs tot en met', 'eur'], 'heating_until' => ['Stooktijd tot (maand-dag)', 'md'], 'heating_from' => ['Stooktijd vanaf (maand-dag)', 'md']]],
        'sleutel' => ['Sleutel en wifi', 'Gasten zien dit pas als alles betaald is', ['key_code' => ['Code van het sleutelkluisje', 'text'], 'wifi_name' => ['Naam van de wifi', 'text'], 'wifi_pass' => ['Wachtwoord van de wifi', 'text']]],
        'gegevens' => ['Jouw gegevens', 'Adres, telefoon en mail', ['address' => ['Adres onder het contract', 'area'], 'city' => ['Plaats boven het contract', 'text'], 'siret' => ['SIRET-nummer, 14 cijfers (komt onderaan de website)', 'siret'], 'phone' => ['Telefoon', 'text'], 'email' => ['Mailadres waar alles vandaan komt en binnenkomt', 'mail'], 'mail_name' => ['Naam die gasten als afzender zien', 'text'], 'copy_to' => ['Stuur een kopie van elke mail aan gasten naar', 'mail0'], 'hold_hours' => ['Aanvraag vasthouden, in uren', 'int'], 'max_people' => ['Meeste personen per huis', 'int'], 'site_url' => ['Adres van deze site (alleen aanpassen bij verhuizen)', 'url']]],
        'google' => ['Google', 'Mag de site gevonden worden?', ['live' => ['Google mag de site vinden', 'check'], 'google_verify' => ['Code van Google Search Console (mag leeg)', 'gcode'], 'geo_26' => ['Plek van huis 26, bijvoorbeeld 47.12345, 3.12345', 'geo'], 'geo_28' => ['Plek van huis 28. Klik in Google Maps met rechts op het huis en kopieer de getallen', 'geo']]],
        'wachtwoord' => ['Wachtwoord', 'Een nieuw wachtwoord kiezen', []], 'mails' => ['Verstuurde mails', 'Terugkijken wat er is verstuurd', []]];
    $g = $seg[2] ?? '';
    if ($post && isset($T[$g])) {
        $here = "instellingen/$g";
        if ($g === 'wachtwoord') { if (!password_verify((string)($_POST['old'] ?? ''), setting('password'))) $flash('Je oude wachtwoord klopt niet.', $here, true); if (strlen((string)($_POST['pw'] ?? '')) < 12) $flash('Kies minstens 12 tekens.', $here, true); set_setting('password', password_hash((string)$_POST['pw'], PASSWORD_DEFAULT)); login((string)$_POST['pw']); $flash('Je nieuwe wachtwoord werkt.', $here); }
        if ($in('do') === 'stripe_off') { set_setting('stripe_key', ''); set_setting('stripe_methods', ''); $flash('Stripe is losgekoppeld.', $here); }
        if (in_array($in('do'), ['stripe', 'stripe_check'], true)) {
            $k = $in('do') === 'stripe' ? preg_replace('/\s+/', '', $in('stripe_key')) : setting('stripe_key');
            if (!preg_match('/^[sr]k_(test|live)_\w{8,}$/', $k)) $flash('Dit is niet de goede sleutel. Die begint met sk_live_ of rk_live_ (sk_test_ is om te proberen).', $here, true);
            try { if ($in('do') === 'stripe') enable_methods($k); connect_stripe($k); } catch (RuntimeException $x) { $flash('Het koppelen lukt niet. ' . $x->getMessage(), $here, true); }
            $flash(stripe_methods() ? 'Stripe werkt. Gasten kunnen nu betalen met ' . implode(' en ', array_map(fn($m) => PAY_METHODS[$m], stripe_methods())) . '.' : 'De sleutel klopt, maar er staat nog geen betaalwijze aan. Zet bij Stripe iDEAL en Bancontact aan en klik op Opnieuw nakijken.', $here, !stripe_methods());
        }
        $new = [];
        foreach ($T[$g][2] as $k => [$n, $kind]) {
            $v = str_replace("\r\n", "\n", $in($k));
            if ($kind === 'siret') { $v = preg_replace('/\s+/', '', $v); if ($v !== '' && !siret_ok($v)) $flash('Dit SIRET-nummer klopt niet. Kijk het nog eens na. Er is niets opgeslagen.', $here, true); }
            if ($kind === 'iban') { $v = strtoupper(str_replace(' ', '', $v)); if ($v !== '') { $x = substr($v, 4) . substr($v, 0, 4); $m = 0; if (preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/', $v)) foreach (str_split($x) as $ch) $m = (int)(($m . (ctype_alpha($ch) ? ord($ch) - 55 : $ch)) % 97); if ($m !== 1) $flash('Dit rekeningnummer klopt niet. Kijk het nog eens na. Er is niets opgeslagen.', $here, true); } $v = trim(chunk_split($v, 4, ' ')); }
            $bad = match ($kind) { 'mail' => !filter_var($v, FILTER_VALIDATE_EMAIL), 'mail0' => $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL), 'md' => !preg_match('/^(0\d|1[0-2])-[0-3]\d$/', $v), 'url' => !preg_match('#^https?://[^/\s]+(/\S*)?$#', $v), 'int' => !ctype_digit($v) || (int)$v < 1, 'eur' => !preg_match('/\d/', $v), default => false };
            if ($bad) $flash("\"$n\" klopt niet. Er is niets opgeslagen.", $here, true);
            $new[$k] = match ($kind) { 'gcode' => preg_match('/(?:content="|verification=|^\s*)([\w-]{20,})/', $v, $m) ? $m[1] : '', 'geo' => preg_match('/(-?\d{1,2}\.\d{4,})\s*,\s*(-?\d{1,3}\.\d{4,})/', $v, $m) ? "$m[1],$m[2]" : '', 'eur' => (string)$cents($v), 'check' => isset($_POST[$k]) ? '1' : '0', default => $v };
        }
        foreach ($new as $k => $v) set_setting($k, $v); $flash('Opgeslagen.', $here);
    }
    if (!isset($T[$g])) {
        echo '<div class="tiles">'; foreach ($T as $k => [$n, $x]) echo '<a href="' . e($to("instellingen/$k")) . '"><strong>' . e($n) . '</strong><span>' . e($x) . '</span></a>'; echo '<a href="' . e($to('koppelingen')) . '"><strong>Andere platforms</strong><span>Airbnb, Booking.com en andere agenda\'s</span></a></div>';
        $title = 'Instellingen'; break;
    }
    echo '<p><a href="' . e($to('instellingen')) . '">Terug naar alle instellingen</a></p><p>' . e($T[$g][1]) . '.</p>';
    if ($T[$g][2]) { echo '<form method="post" class="form" data-guard>' . csrf();
        foreach ($T[$g][2] as $k => [$n, $kind]) { $v = setting($k);
            echo match ($kind) { 'area' => '<label>' . e($n) . '<textarea name="' . $k . '" rows="4">' . e($v) . '</textarea></label>', 'check' => '<label class="check"><input type="checkbox" name="' . $k . '"' . ($v === '1' ? ' checked' : '') . '> ' . e($n) . '</label>',
                default => '<label>' . e($n) . ($kind === 'eur' ? ', in euro' : '') . '<input name="' . $k . '"' . match ($kind) { 'int' => ' type="number" min="1"', 'mail', 'mail0' => ' type="email"', 'eur' => ' inputmode="decimal"', default => '' } . ' value="' . e($kind === 'eur' ? $eur($v) : $v) . '"></label>' }; }
        echo '<button class="btn">Opslaan</button></form>'; }
    if ($g === 'betalen') {
        echo '<h2>Stripe</h2>'; $k = setting('stripe_key');
        if ($k !== '') { echo '<p class="allok">Stripe is gekoppeld' . (str_contains($k, '_test_') ? ' in de proefstand. Er wordt geen echt geld betaald.' : '.') . '</p><ul>'; foreach (PAY_METHODS as $m => $n) echo '<li>' . e($n) . ': <strong>' . (in_array($m, stripe_methods(), true) ? 'aan' : 'uit') . '</strong></li>';
            echo '</ul><p class="hint">Aan- en uitzetten doe je bij Stripe. Andere betaalwijzen, zoals creditcard, laat de site nooit zien. Die kosten te veel.</p><form method="post">' . csrf() . '<button class="plain" name="do" value="stripe_check">Opnieuw nakijken</button> <button class="plain" name="do" value="stripe_off" data-confirm="Stripe loskoppelen? Gasten kunnen dan alleen nog naar je eigen rekening overmaken.">Stripe loskoppelen</button></form>'; }
        echo '<details class="item"' . ($k === '' ? ' open' : '') . '><summary>' . ($k === '' ? 'Zo koppel je Stripe' : 'Een andere sleutel invullen') . '</summary><ol class="uitleg"><li>Maak een account op <a href="https://dashboard.stripe.com/register" target="_blank" rel="noopener">stripe.com</a> en vul alles in, ook je bankrekening.</li><li>Zoek bij Stripe naar "API-sleutels" en kopieer de geheime sleutel. Die begint met sk_live_.</li><li>Plak hem hieronder. Geef hem aan niemand anders en zet hem niet in een mail. De site zet iDEAL en Bancontact dan zelf aan bij Stripe.</li></ol><form method="post" class="form">' . csrf() . '<label>Geheime sleutel van Stripe<input type="password" name="stripe_key" autocomplete="off" required></label><button class="btn" name="do" value="stripe">Koppelen</button></form></details>';
    }
    if ($g === 'wachtwoord') echo '<form method="post" class="small">' . csrf() . '<label>Oud wachtwoord<input type="password" name="old" required autocomplete="current-password"></label><label>Nieuw wachtwoord (minstens 12 tekens)<input type="password" name="pw" minlength="12" required autocomplete="new-password"></label><button class="btn">Wijzigen</button></form>';
    if ($g === 'mails') foreach (rows('SELECT * FROM mails ORDER BY id DESC LIMIT 50') as $m) echo '<details class="item"><summary>' . ($m['ok'] ? '' : 'Niet verstuurd: ') . e($m['subject']) . '</summary><p class="hint">Aan ' . e($m['rcpt']) . ', ' . date('j-n-Y H:i', (int)$m['ts']) . '</p><p>' . nl2br(e($m['body'])) . '</p></details>';
    $title = $T[$g][0]; break;
default: redirect($to());
}
page($title, (string)ob_get_clean());
