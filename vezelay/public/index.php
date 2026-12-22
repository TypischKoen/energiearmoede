<?php
declare(strict_types=1);
if (PHP_SAPI === 'cli-server') {
    $f = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($f) && !str_ends_with($f, '.php')) return false;
    $_SERVER['SCRIPT_NAME'] = '/index.php';
}
require __DIR__ . '/../src/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
set_exception_handler(function (Throwable $x) { error_log((string)$x); http_response_code(500); echo 'Er ging iets mis. Probeer het later opnieuw of bel Koert. / Something went wrong, please try again later.'; });

$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (base() !== '' && str_starts_with($path, base())) $path = substr($path, strlen(base()));
$path = trim($path, '/'); $seg = $path === '' ? [] : explode('/', $path); $method = $_SERVER['REQUEST_METHOD'];
if ($method === 'HEAD') $method = 'GET';

function render(string $tpl, array $v = [], int $code = 200): never {
    http_response_code($code); extract($v);
    ob_start(); require ROOT . "/templates/$tpl.php"; $content = ob_get_clean();
    require ROOT . '/templates/layout.php'; exit;
}

if ($path === 'robots.txt') { header('Content-Type: text/plain'); exit(setting('live') === '1' ? "User-agent: *\nDisallow: " . url('beheer') . "\nSitemap: " . abs_url('sitemap.xml') . "\n" : "User-agent: *\nDisallow: /\n"); }
if ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8'); exit(sitemap());
}
if (($seg[0] ?? '') === 'api' && ($seg[1] ?? '') === 'v1') api($method, array_slice($seg, 2));
if (($seg[0] ?? '') === 'ical' && preg_match('/^([a-f0-9]{32})\.ics$/', $seg[1] ?? '', $m) && ($c = ical_channel($m[1]))) {
    header('Content-Type: text/calendar; charset=utf-8'); header('Cache-Control: no-store'); exit(ical_export($c));
}
if (($seg[0] ?? '') === 'cron' && hash_equals(setting('cron_key'), $seg[1] ?? '')) { tick(); exit('ok'); }
register_shutdown_function('maybe_tick');
if ($path === 'stripe' && $method === 'POST') {
    // Alleen een seintje: of er echt betaald is, vragen we zelf aan Stripe
    $ref = json_decode((string)file_get_contents('php://input', false, null, 0, 200000), true)['data']['object']['id'] ?? '';
    if (is_string($ref) && $ref !== '') check_payments(null, $ref);
    exit('ok');
}
if (($seg[0] ?? '') === 'beheer') { require ROOT . '/src/admin.php'; exit; }

// Oude adressen van de WordPress-site
$old = ['rivierhuis' => ['nl', '26'], 'vissershuis' => ['nl', '28'], 'prijzen' => ['nl', 'book'], 'praktisch' => ['nl', 'practical'], 'auto' => ['nl', 'practical'], 'ov' => ['nl', 'practical'], 'bereikbaarheid' => ['nl', 'practical'], 'vezelay' => ['nl', 'vezelay'], 'sabbatical' => ['nl', 'vezelay'], 'contact' => ['nl', 'contact'], '26info' => ['nl', '26'], '28info' => ['nl', '28'], 'e/riverhouse' => ['en', '26'], 'e/fisherhouse' => ['en', '28'], 'e/prices' => ['en', 'book'],
    'd/flusshaus' => ['de', '26'], 'd/fischerhaus' => ['de', '28'], 'd/preise' => ['de', 'book'], 'f/maison-riviere' => ['fr', '26'], 'f/maison-pecheur' => ['fr', '28'], 'f/prix' => ['fr', 'book'], 'e' => ['en', 'home'], 'd' => ['de', 'home'], 'f' => ['fr', 'home']];
if ($n = old_page(rawurldecode($path))) redirect($n, 301);
if (isset($old[$path])) redirect(page_url($old[$path][1], $old[$path][0]), 301);
if ($n = ['mariamagdalena' => 5, 'arthur' => 3][$path] ?? 0) redirect(story_url($n, 'nl'), 301);
$old = ['omgeving' => '', 'doen' => '', 'zien' => '#trips', 'wandelen' => '#walk', 'fietsen' => '#bike', 'kanoen' => '#canoe', 'zwemmen' => '#swim', 'eten' => '#eat', 'markten' => '#eat', 'bodemschatten' => '#nature', 'vanalles' => '#nature', 'laagseizoen' => ''];
if (isset($old[$path])) redirect(page_url('area', 'nl') . $old[$path], 301);
// Alles onder /nieuw stond op de testsite. De rest van de oude site gaat naar de pagina die er het meest op lijkt
if (($seg[0] ?? '') === 'nieuw' && base() === '') redirect(url(implode('/', array_slice($seg, 1))) . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''), 302);
$l = ['e' => 'en', 'd' => 'de', 'f' => 'fr'][$seg[0] ?? ''] ?? 'nl'; $rest = $l === 'nl' ? $seg : array_slice($seg, 1);
$to = match ($rest[0] ?? '') { 'helpie_faq', 'helpie_faq_group', 'helpie_faq_category', '3d-flip-book', 'info' => 'faq', 'service', 'booking-confirmation', 'zoekresultaten' => 'book', 'vertrek' => 'practical', 'sabbaticals' => 'vezelay', 'author' => 'home',
    'accommodation' => preg_match('/fisher|visser/', $rest[1] ?? '') ? '28' : '26', 'faq' => $l !== 'nl' && isset($rest[1]) ? 'faq' : null, default => null };
if ($to !== null) redirect(page_url($to, $l), 301);
if (count($seg) === 2 && ($l = ['e' => 'en', 'd' => 'de', 'f' => 'fr'][$seg[0]] ?? null)) redirect(page_url('area', $l), 301);

if (!$seg) {
    $want = 'nl';
    foreach (explode(',', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '') as $x) if (isset(LANGS[$k = strtolower(substr(trim($x), 0, 2))])) { $want = $k; break; }
    header('Vary: Accept-Language'); redirect(page_url('home', $want), 302);
}
if (!isset(LANGS[$seg[0]])) render('404', ['page' => null, 'title' => t('404.title')], 404);
lang($seg[0]);

if (($seg[1] ?? '') === 'b' && ($b = row('SELECT * FROM bookings WHERE token=?', [$seg[2] ?? '']))) {
    expire_requests(); $id = (int)$b['id']; $here = url(lang() . "/b/{$b['token']}"); $err = null; $back = $_GET['betaald'] ?? null;
    header('Cache-Control: no-store'); header('Referrer-Policy: no-referrer'); header('X-Robots-Tag: noindex');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; base-uri 'none'; form-action 'self' https://checkout.stripe.com; frame-ancestors 'none'");
    try {
        if ($back === '1') check_payments($id);
        if ($method === 'POST') {
            $do = (string)($_POST['do'] ?? ''); $who = clean_line(is_string($_POST['who'] ?? null) ? $_POST['who'] : '');
            if (str_starts_with($do, 'sign') && ($_POST['v'] ?? '') !== md5($b['contract'])) redirect($here); // contract is intussen aangepast
            if (str_starts_with($do, 'sign') && $b['status'] === 'accepted' && !$b['signed']) { if ($who === '' || empty($_POST['agree'])) $err = 'sign'; else sign_contract($id, $who); }
            if (!$err && in_array($do, ['sign_pay', 'pay'], true) && rate_ok('pay', 20, 3600)) {
                $b = row('SELECT * FROM bookings WHERE id=?', [$id]);
                if ($b['signed'] || $b['status'] === 'paid') redirect(start_checkout($b) ?? "$here?betaald=1");
            }
            if ($do === 'nostory') { once($b, 'nostory'); redirect("$here#verhalen"); }
            if (!$err) redirect($here);
        }
    } catch (RuntimeException $x) { error_log((string)$x); if ($method === 'POST') redirect("$here?betaald=0"); }
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]);
    if (preg_match('/^sleutel-(\d)$/', $seg[3] ?? '', $m)) { $f = key_photos()[(int)$m[1] - 1] ?? null; if (!$f || !key_visible($b)) render('404', ['page' => null, 'title' => t('404.title')], 404); header('Content-Type: image/webp'); header('Content-Length: ' . filesize($f)); readfile($f); exit; }
    if (($seg[3] ?? '') === 'contract' && $b['contract'] !== '') render('contract-page', ['page' => null, 'b' => $b, 'title' => t('contract.title')]);
    render('status', ['page' => null, 'b' => $b, 'err' => $err, 'back' => $back, 'title' => t('status.title', ['house' => house_name($b['house'])])]);
}
if (count($seg) === 3 && $seg[1] === SLUGS[lang()]['stories']) foreach (STORY_PAGES as $n => [, $s]) if ($s[lang()] === $seg[2]) render('story', ['page' => 'stories', 'story' => $n, 'title' => t("story.$n.head")]);
if (count($seg) === 3 && $seg[1] === SLUGS[lang()]['area']) foreach (TIP_PAGES as $n => [, , $s]) if ($s[lang()] === $seg[2]) render('tip', ['page' => 'area', 'story' => $n, 'title' => t("tip.$n.head")]);
$page = count($seg) > 2 ? false : array_search($seg[1] ?? '', SLUGS[lang()], true);
if ($page === false) render('404', ['page' => null, 'title' => t('404.title')], 404);
$page = (string)$page;

if ($page === 'book') {
    $g = ($method === 'POST' ? $_POST : $_GET); $g = array_filter($g, 'is_scalar'); $err = null;
    $house = (string)($g['house'] ?? ''); $from = (string)($g['from'] ?? ''); $wk = max(1, (int)($g['weeks'] ?? 1));
    if ($method === 'POST' && !isset($g['recalc'])) {
        if (($g['website'] ?? '') !== '') redirect(page_url('home')); // robot
        if (empty($g['agree'])) $err = 'agree';
        else {
            if (isset(HOUSES[$house])) sync_all(300, $house);
            $test = quote($house, $from, $wk, $g);
            if (isset($test['error'])) $err = $test['error'];
            elseif (!rate_ok('book', 6, 3600)) $err = 'rate';
            else {
                $r = create_booking($house, $from, $wk, ['lang' => lang()] + $g);
                if (isset($r['booking'])) { mail_guest($r['booking'], 'requested'); mail_request($r['booking']); redirect(url(lang() . '/b/' . $r['booking']['token'])); }
                $err = $r['error'];
            }
        }
        if ($err) http_response_code(422);
    }
    $quote = $from !== '' ? quote($house, $from, $wk, $g) : null;
    if ($quote && !$err) $err = $quote['error'] ?? (is_free($house, $from, $quote['end']) ? null : 'taken');
    render('book', compact('page', 'g', 'err', 'house', 'from', 'wk', 'quote') + ['title' => t('book.title')], $method === 'POST' && $err ? 422 : 200);
}
if ($page === 'contact') {
    $g = array_filter($_POST, 'is_scalar'); $err = $done = null;
    if ($method === 'POST' && ($g['website'] ?? '') === '') {
        $name = clean_line((string)($g['name'] ?? '')); $mail = clean_line((string)($g['email'] ?? '')); $msg = mb_substr(trim((string)($g['message'] ?? '')), 0, 4000);
        $err = match (true) { $name === '' => 'name', !filter_var($mail, FILTER_VALIDATE_EMAIL) => 'email', $msg === '' => 'message', !rate_ok('contact', 5, 3600) => 'rate', default => null };
        if (!$err) $done = send_mail(setting('email'), "Bericht van $name via vezelay.eu", "Van: $name <$mail>\n\n$msg", $mail) ? 'sent' : 'failed';
    }
    render('contact', compact('page', 'g', 'err', 'done') + ['title' => t('contact.title')], $err ? 422 : 200);
}
if (isset(HOUSES[$page])) render('house', ['page' => $page, 'h' => $page, 'title' => house_name($page)]);
render($page, ['page' => $page, 'title' => $page === 'home' ? '' : t((['vezelay' => 'vez', 'practical' => 'prac'][$page] ?? $page) . '.title')]);
