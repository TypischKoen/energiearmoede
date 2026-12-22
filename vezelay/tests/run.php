<?php
// php tests/run.php : draait op een tijdelijke database
$tmp = sys_get_temp_dir() . '/vz-' . getmypid(); mkdir($tmp); putenv("VEZELAY_DB=$tmp/t.sqlite"); putenv('VEZELAY_NO_MAIL=1');
register_shutdown_function(function () use ($tmp) { array_map('unlink', glob("$tmp/*")); rmdir($tmp); });
require __DIR__ . '/../src/bootstrap.php';
$n = $bad = 0;
function ok(string $what, mixed $got, mixed $want): void { global $n, $bad; $n++; if ($got !== $want) { $bad++; echo "FOUT  $what\n  kreeg: " . json_encode($got) . "\n  wilde: " . json_encode($want) . "\n"; } }
// Vaste testprijzen ver genoeg in de toekomst, los van de echte tarieven
q('DELETE FROM prices'); $sat = (new DateTimeImmutable('first saturday of july ' . (date('Y') + 2)))->format('Y-m-d');
foreach ([0 => 60000, 7 => 70000, 14 => 39500, 21 => 60000] as $d => $c) q('INSERT INTO prices VALUES(?,?)', [add_days($sat, $d), $c]);
$who = ['name' => 'Test', 'email' => 'gast@example.com', 'adults' => 2]; $w = fn(int $i) => add_days($sat, 7 * $i);

ok('2 volwassenen', quote('26', $sat, 1, ['adults' => 2])['total'], 60000 + 7400 + 88 * 14);
ok('aanbetaling 25% met borg, op tientjes', [quote('26', $sat, 1, ['adults' => 2])['down'], down_payment(57484), down_payment(100)], [20000, 14000, 0]);
ok('2 weken telt op', quote('26', $sat, 2, ['adults' => 2])['total'], 130000 + 7400 + 88 * 28);
foreach ([[2, 2, [0, 0]], [3, 0, [0, 0]], [4, 0, [1, 0]], [3, 1, [0, 1]], [2, 3, [0, 1]], [4, 2, [2, 0]], [5, 0, [2, 0]]] as [$a, $c, $x]) ok("extra bij $a+$c", extra_people($a, $c), $x);
ok('alleen in rustige week', quote('26', $w(2), 1, ['adults' => 1])['lines'][0]['cents'], 35000);
ok('alleen in drukke week', quote('26', $sat, 1, ['adults' => 1])['lines'][0]['cents'], 60000);
ok('tweede tweepersoonsbed alleen in 26', array_map(fn($h) => array_sum(array_map(fn($l) => $l['k'] === 'sheets_double' ? $l['n'] : 0, quote($h, $sat, 1, ['adults' => 2, 'sheets_double' => 3])['lines'])), ['26', '28']), [2, 1]);
ok('linnen', quote('26', $sat, 1, ['adults' => 2, 'sheets_single' => 2, 'sheets_double' => 1, 'kitchen' => 1, 'towels' => 2])['total'], 60000 + 7400 + 1232 + 2000 + 2000 + 700 + 2000);
ok('negatief linnen telt niet', quote('26', $sat, 1, ['adults' => 2, 'towels' => -5])['total'], 68632);
ok('borg zomer', quote('26', $sat, 1, ['adults' => 2])['borg'], 10000);
ok('stookweek', [is_heating_week('2027-01-02'), is_heating_week('2027-04-10'), is_heating_week('2027-04-17'), is_heating_week('2027-09-11'), is_heating_week('2027-09-18')], [true, true, false, false, true]);
foreach ([['99', $sat, 1, 2, 'house'], ['26', add_days($sat, 1), 1, 2, 'date'], ['26', 'x', 1, 2, 'date'], ['26', '2020-01-04', 1, 2, 'date'], ['26', $sat, 9, 2, 'date'], ['26', $sat, 1, 8, 'people'], ['26', $sat, 1, 0, 'people'], ['26', $w(3), 2, 2, 'noprice']] as [$h, $d, $k, $a, $e]) ok("fout $e", quote($h, $d, $k, ['adults' => $a])['error'] ?? null, $e);

$b = create_booking('26', $sat, 1, $who)['booking'];
ok('nieuwe aanvraag', $b['status'], 'requested'); ok('week bezet', is_free('26', $sat, $w(1)), false); ok('ander huis vrij', is_free('28', $sat, $w(1)), true); ok('aansluitende week vrij', is_free('26', $w(1), $w(2)), true);
ok('dubbel geweigerd', create_booking('26', $sat, 1, $who)['error'] ?? null, 'taken');
ok('goedkeuren kan pas na instellen', set_status($b['id'], 'accepted'), 'setup'); set_setting('iban', 'X');
q('UPDATE bookings SET expires=1 WHERE id=?', [$b['id']]); ok('verlopen geeft vrij', is_free('26', $sat, $w(1)), true);
$b2 = create_booking('26', $sat, 1, $who)['booking']; ok('verlopen niet meer goed te keuren als bezet', set_status($b['id'], 'accepted'), 'taken');
ok('goedkeuren', set_status($b2['id'], 'accepted'), null); ok('niet direct terug', set_status($b2['id'], 'declined'), 'state'); ok('betaald', set_status($b2['id'], 'paid'), null);
ok('kapotte mail', create_booking('28', $sat, 1, ['email' => "a@b.nl\r\nBcc: x@y.nl"] + $who)['error'] ?? null, 'email');
ok('regeleinde uit naam', create_booking('28', $w(1), 1, ['name' => "Jan\r\nBcc: x"] + $who)['booking']['name'], 'Jan Bcc: x');
ok('mail in taal van gast', (create_booking('28', $w(3), 1, ['lang' => 'fr'] + $who)['booking'] ?? [])['lang'] ?? null, 'fr');

$ics = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:a1\r\nDTSTART;VALUE=DATE:" . str_replace('-', '', $w(2)) . "\r\nDTEND;VALUE=DATE:" . str_replace('-', '', $w(3)) . "\r\nSUMMARY:Reser\r\n ved\r\nEND:VEVENT\r\nBEGIN:VEVENT\r\nUID:b9@vezelay.eu\r\nDTSTART;VALUE=DATE:20990101\r\nDTEND;VALUE=DATE:20990108\r\nEND:VEVENT\r\nBEGIN:VEVENT\r\nUID:c\r\nSTATUS:CANCELLED\r\nDTSTART:20990201T150000Z\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n";
ok('ical lezen', array_map(fn($x) => [$x['uid'], $x['label']], ical_parse($ics)), [['a1', 'Reserved'], ['b9@vezelay.eu', '']]);
foreach (['A', 'B'] as $x) q('INSERT INTO channels(house,name,url,token) VALUES(?,?,?,?)', ['26', $x, 'https://example.com', $x]); [$A, $B] = rows('SELECT * FROM channels ORDER BY id');
ok('ophalen', sync_channel($A, fn() => $ics), true); ok('eigen blokkade niet terug', (int)val('SELECT COUNT(*) FROM blocks'), 1); ok('platform blokkeert week', is_free('26', $w(2), $w(3)), false);
ok('fout bij ophalen', sync_channel($A, fn() => throw new RuntimeException('weg')), false); ok('blokkade blijft', (int)val('SELECT COUNT(*) FROM blocks'), 1);
ok('halve agenda telt als fout', sync_channel($A, fn() => "BEGIN:VCALENDAR\r\n"), false); ok('blokkade blijft nog steeds', (int)val('SELECT COUNT(*) FROM blocks'), 1);
ok('jaarwisseling', [week_label('2027-12-25', '2028-01-01', true), week_label('2027-01-02', '2027-01-09', true), week_label('2027-12-25', '2028-01-01'), money(35000, 'nl')], ['25 dec 2027 - 1 jan 2028', '2 jan - 9 jan 2027', '25 dec - 1 jan', "€\u{00a0}350"]);
ok('eigen link per huis', [ical_channel(ical_token('26')), ical_channel(ical_token('28'))['house'], ical_token('26') !== ical_token('28'), ical_channel('A')['name'], ical_channel(str_repeat('0', 32)), substr_count(ical_export(ical_channel(ical_token('26'))), 'BEGIN:VEVENT') >= 2], [['house' => '26', 'id' => 0], '28', true, 'A', null, true]);
ok('niet terug naar zelfde platform', substr_count(ical_export($A), 'BEGIN:VEVENT'), 1); ok('wel naar ander platform', substr_count(ical_export($B), 'BEGIN:VEVENT'), 2); ok('geen gastnaam in agenda', str_contains(ical_export($B), 'Test'), false);
ok('lege agenda geeft vrij', [sync_channel($A, fn() => "BEGIN:VCALENDAR\r\nEND:VCALENDAR"), is_free('26', $w(2), $w(3))], [true, true]);
ok('interne adressen geweigerd', [safe_url('http://127.0.0.1/'), safe_url('http://169.254.169.254/'), safe_url('file:///etc/passwd')], [null, null, null]);
ok('link in tekst', rich('[a](https://x.nl/?a=1&b=2) [b](javascript:x)'), '<p><a href="https://x.nl/?a=1&amp;b=2" rel="noopener">a</a> [b](javascript:x)</p>');
ok('link naar eigen pagina', [rich('[a](page:practical#shop)'), rich('[a](page:bestaatniet)')], ['<p><a href="' . e(page_url('practical')) . '#shop">a</a></p>', '<p>a</p>']);
$tk = array_map(fn($l) => array_keys(default_texts($l)), array_keys(LANGS)); ok('zelfde tekstsleutels in alle talen', [array_diff($tk[0], $tk[1]), array_diff($tk[0], $tk[2]), array_diff($tk[0], $tk[3])], [[], [], []]);
ok('html ontsnapt', rich("<script>x</script>"), '<p>&lt;script&gt;x&lt;/script&gt;</p>');
ok('afzender', mail_from('info@vezelay.eu'), '"Koert | Vezelay.eu" <info@vezelay.eu>'); set_setting('mail_name', "Koért, \"x\"\r\nBcc: a"); ok('afzender zonder rare tekens', mail_from('a@b.nl'), '"Kort xBcc a" <a@b.nl>'); set_setting('mail_name', 'Koert | Vezelay.eu');
ok('week en weken', array_map(fn($x) => t('line.rent', ['n' => $x[1]], $x[0]), [['nl', 1], ['nl', 2], ['en', 1], ['en', 3], ['de', 1], ['de', 2], ['fr', 1], ['fr', 2]]), ['Huur, 1 week', 'Huur, 2 weken', 'Rent, 1 week', 'Rent, 3 weeks', 'Miete, 1 Woche', 'Miete, 2 Wochen', 'Loyer, 1 semaine', 'Loyer, 2 semaines']);
foreach (array_keys(LANGS) as $l) { lang($l); $f = faq_items(); ok("alle vragen gevuld en ingedeeld ($l)", [array_keys($f), array_sum(array_map('count', $f)), preg_match('/page:|\{/', implode('', array_map(fn($x) => rich($x['a']), array_merge(...array_values($f)))))], [FAQ_CATS, count(faq_seed()), 0]); ok("elf beelden met plek ($l)", [count($c = table_rows(t('vez.capitals'), 4)), count(array_filter($c, fn($x) => preg_match('/^[LR][1-9]$/', $x[0]))), count(array_filter($c, fn($x) => $x[1] && $x[2] && $x[3]))], [11, 9, 11]); } lang('nl');
$s = require __DIR__ . '/../seed/data.php'; ok('alle foto\'s bestaan', array_filter($s['photos'], fn($p) => !is_file(ROOT . "/public/assets/img/$p[1]-1800.webp") || !is_file(ROOT . "/public/assets/img/$p[1]-720.webp") || count($p[2]) !== 4), []); ok('53 prijsweken', count($s['prices']), 53); ok('steekproef prijzen', [$s['prices']['2027-04-24'], $s['prices']['2027-07-17'], $s['prices']['2027-08-21'], $s['prices']['2027-10-30'], $s['prices']['2027-12-25'], $s['prices']['2028-01-01']], [695, 1145, 825, 545, 595, 565]);

// Contract, zelf ingevoerde boeking en betalen via een nagebouwde Stripe
lang('nl'); $w = fn(int $i) => add_days($sat, 7 * $i); $state = "$tmp/stripe.json"; putenv("STRIPE_STATE=$state"); $port = random_int(20000, 60000); putenv("VEZELAY_STRIPE=http://127.0.0.1:$port");
$srv = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", __DIR__ . '/stripe.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pp); register_shutdown_function(fn() => proc_terminate($srv));
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) usleep(50000);
$st = fn() => json_decode(file_get_contents($state), true); $get = fn(int $id) => row('SELECT * FROM bookings WHERE id=?', [$id]); $mails = fn(string $to = 'gast@example.com') => (int)val('SELECT COUNT(*) FROM mails WHERE rcpt=?', [$to]);
$pay = function (string $u): void { @file_get_contents($u, false, stream_context_create(['http' => ['follow_location' => 0]])); };
$own = ['name' => 'Jan {iban} Test', 'adults' => 3] + $who; $d1 = add_days($sat, 100); $d2 = add_days($sat, 106);
$c = create_custom('26', $d1, $d2, 35500, $own)['booking'];
ok('eigen boeking', [$c['status'], $c['end'], (int)$c['total'], $c['expires']], ['requested', $d2, 35500 + 7400 + 88 * 18, null]);
foreach ([['26', $d1, $d2, 100, 'taken'], ['26', $d2, $d1, 100, 'dates'], ['28', $d1, $d2, 0, 'rent'], ['30', $d1, $d2, 100, 'house']] as [$h, $a, $z, $r, $e]) ok("eigen boeking fout $e", create_custom($h, $a, $z, $r, $own)['error'] ?? null, $e);
ok('voorstel aanpassen', update_offer($c, 3, 0, 35500, 7400, 13000, "Regel een.\n\nRegel twee."), null); $c = $get($c['id']); ok('bedragen als in het voorbeeldcontract', [grand($c), (int)$c['down']], [57484, 14000]);
ok('te veel mensen', is_string(update_offer($c, 9, 0, 100, 0, 0, '')), true); ok('kenmerk', booking_ref(['start' => '2026-11-09', 'end' => '2026-11-15', 'house' => '26']), '0911 1511 2626');
foreach (array_keys(LANGS) as $l) { $x = make_contract($c, $l, true); ok("contract compleet ($l)", [preg_match_all('/\{(?!iban\})[a-z_|]+/', $x), str_contains($x, 'Jan {iban} Test'), str_contains($x, money(14000, $l)), str_contains($x, money(43484, $l)), substr_count($x, "\x02") === substr_count($x, "\x03")], [0, true, true, true, true]);
    foreach (default_texts($l) as $k => $v) if (preg_match('/^mail\.\w+\.body$/', $k)) { q('UPDATE bookings SET lang=? WHERE id=?', [$l, $c['id']]); mail_guest($get($c['id']), explode('.', $k)[1], ['got' => 'x', 'amount' => 'x', 'reason' => 'x']); ok("mail $k ($l)", preg_match('/\{[a-z_]+\}/', str_replace('{iban}', '', (string)val('SELECT subject||body FROM mails ORDER BY id DESC LIMIT 1'))), 0); } }
q("UPDATE bookings SET lang='nl' WHERE id=?", [$c['id']]); q('DELETE FROM mails');
ok('contract versturen', set_status($c['id'], 'accepted'), null); $c = $get($c['id']); ok('contract bewaard', strlen($c['contract']) > 1500, true);
ok('eerst aanbetaling', next_payment($c), ['kind' => 'down', 'cents' => 14000, 'by' => '']);
sign_contract($c['id'], 'Jan'); sign_contract($c['id'], 'Piet'); $c = $get($c['id']); ok('akkoord één keer', [$c['signed_name'], $mails(setting('email'))], ['Jan', 1]); ok('na akkoord niet meer aan te passen', is_string(update_offer($c, 2, 0, 1, 0, 0, '')), true);
ok('zonder sleutel geen betaalpagina', start_checkout($c), null); $e = ''; try { refresh_methods('sk_test_fout'); } catch (RuntimeException $x) { $e = $x->getMessage(); } ok('foute sleutel', $e, 'Stripe: Invalid API Key provided');
set_setting('stripe_key', 'sk_test_goed'); refresh_methods(); ok('iDEAL staat nog uit', stripe_methods(), ['bancontact']);
enable_methods('sk_test_goed'); enable_methods('sk_test_goed'); refresh_methods(); ok('zelf aangezet, geen creditcard', [stripe_methods(), $st()['aan']], [['ideal', 'bancontact'], ['card', 'bancontact', 'ideal']]);
$go = fn(string $do, string $u) => $pay(str_replace('betaal', $do, $u)); $B = '?met=traag';
$u = start_checkout($c); ok('zelfde betaalpagina', start_checkout($c), $u); check_payments(); ok('nog niet betaald', [received($c['id']), $get($c['id'])['status'], $st()['s']['cs_1']['types'], $st()['s']['cs_1']['amount_total']], [0, 'accepted', ['ideal', 'bancontact'], 14000]);
$pay($u); check_payments(null, 'cs_bestaatniet'); ok('onbekend seintje doet niets', received($c['id']), 0); q('DELETE FROM mails'); check_payments(null, 'cs_1'); check_payments(); $c = $get($c['id']);
ok('aanbetaald', [$c['status'], received($c['id']), fully_paid($c), $mails(), $mails(setting('email'))], ['paid', 14000, false, 1, 1]); ok('dan de rest', [next_payment($c)['kind'], next_payment($c)['cents']], ['rest', 43484]);
$u2 = start_checkout($c); ok('bank erbij', [bank_payment($c['id'], 3484, 'n1'), bank_payment($c['id'], 3484, 'n1')], [true, false]); $u3 = start_checkout($c); ok('nieuw bedrag, oude pagina dicht', [$u3 !== $u2, $st()['s']['cs_2']['status'], $st()['s']['cs_3']['amount_total']], [true, 'expired', 40000]);
$pay($u3 . $B); check_payments(); drop_open($c['id']); ok('bank nog bezig: geen tweede betaling', [start_checkout($c), received($c['id']), val("SELECT status FROM payments WHERE ref='cs_3'")], [null, 17484, 'open']);
$go('binnen', $u3); check_payments(); $c = $get($c['id']); ok('alles betaald', [fully_paid($c), next_payment($c), start_checkout($c)], [true, null, null]); q('DELETE FROM mails');
ok('te veel terug', is_string(refund($c, 99999999, 'a', true, 'x')), true); ok('borg terug', [refund($c, 45000, 'b', true, 'x'), refund($c, 45000, 'b', true, 'x')], [null, null]); ok('terug in twee delen, één keer', [$st()['r'], received($c['id'])], [['refund-b-0' => 40000, 'refund-b-1' => 5000], 12484]); $c = $get($c['id']); ok('na de borg niets meer te betalen', [next_payment($c), fully_paid($c), start_checkout($c)], [null, true, null]);
$pay("http://127.0.0.1:$port/aan/wero"); set_setting('stripe_day', ''); q("UPDATE channels SET url=''"); tick(); ok('dure Wero komt er niet bij', [stripe_methods(), setting('stripe_day')], [['ideal', 'bancontact'], today()]);
// Annuleren volgens het contract: 100 euro, de aanbetaling, alles min schoonmaak en borg, alles min borg
$x = create_booking('28', $w(2), 1, $who)['booking']; update_offer($x, 2, 0, 60000, 7400, 10000, ''); set_status($x['id'], 'accepted'); bank_payment($x['id'], grand($get($x['id'])), 'n2'); $x = $get($x['id']);
ok('terug bij annuleren', array_map(fn($d) => received($x['id']) - cancel_refund($x, $d), [add_days($x['start'], -200), add_days($x['start'], -60), add_days($x['start'], -20), add_days($x['start'], -1)]), [10000, (int)$x['down'], 60000, 67400]);
// Kort voor aankomst: alles ineens, daarna herinneringen
$y = create_custom('28', add_days(today(), 10), add_days(today(), 13), 20000, $who)['booking']; set_status($y['id'], 'accepted'); $y = $get($y['id']); ok('kort dag: alles ineens', [next_payment($y)['cents'], next_payment($y)['by']], [grand($y), today()]);
bank_payment($y['id'], (int)$y['down'], 'n3'); q('DELETE FROM mails'); set_setting('live', '1'); q("UPDATE channels SET url=''"); tick(); tick(); ok('één herinnering bij te laat', [$mails(), $mails(setting('email'))], [1, 1]); ok('seintje één keer aangemeld', $st()['h'], 1);
q('INSERT INTO bookings(token,house,start,end,adults,children,name,email,status,source,quote,total,down,borg,created) VALUES(?,?,?,?,2,0,?,?,?,?,?,1000,0,0,1)', ['zz', '26', add_days(today(), 2), add_days(today(), 4), 'P', 'p@example.com', 'paid', 'Airbnb', '[]']); $z = row("SELECT * FROM bookings WHERE token='zz'"); ok('sleutel alleen rond verblijf', [key_visible($z), key_visible(['end' => add_days(today(), -1)] + $z), key_visible(['status' => 'cancelled'] + $z)], [true, false, false]); ok('platform int zelf', [next_payment($z), fully_paid($z)], [null, true]);
// Mails rond het verblijf: elk één keer, en alleen op het goede moment
q('DELETE FROM mails'); $stay = function (int $from, int $to, bool $paid = true, string $src = 'website') { static $i = 0; $i++; q('INSERT INTO bookings(token,house,start,end,adults,children,name,email,status,source,quote,total,down,borg,created) VALUES(?,?,?,?,2,0,?,?,?,?,?,1000,0,500,1)', ["st$i", '26', add_days(today(), $from), add_days(today(), $to), "S$i", "s$i@example.com", 'paid', $src, '[]']); $id = (int)db()->lastInsertId(); if ($paid) q("INSERT INTO payments(booking_id,kind,method,cents,status,ref,created,paid) VALUES(?,'all','bank',1500,'paid',?,1,1)", [$id, "st$i"]); return "s$i@example.com"; };
$g = [$stay(4, 9), $stay(3, 9), $stay(0, 7), $stay(2, 9, false), $stay(-2, 3), $stay(-7, 0), $stay(-8, -1), $stay(-20, -8), $stay(-8, -1, true, 'Airbnb'), $stay(1, 3, true, 'Airbnb')]; q('UPDATE bookings SET auto=? WHERE token=?', [',x,', 'zz']); q("UPDATE bookings SET status='cancelled' WHERE name NOT LIKE 'S%'"); stay_mails(); stay_mails();
ok('verblijfsmails naar gasten', array_map(fn($x) => $mails($x), $g), [0, 1, 1, 0, 0, 0, 1, 0, 1, 1]); ok('bedankje zonder borg via platform', array_map(fn($x) => str_contains((string)val('SELECT body FROM mails WHERE rcpt=?', [$x]), 'De borg'), [$g[6], $g[8]]), [true, false]); ok('eigenaar: open bedrag en borg', array_column(rows('SELECT subject FROM mails WHERE rcpt=? ORDER BY id', [setting('email')]), 'subject'), ['Let op: S4 heeft nog niet alles betaald', 'Borg terug: S7']);
ok('geen losse accolades in verblijfsmails', (int)val("SELECT count(*) FROM mails WHERE body LIKE '%{%' OR subject LIKE '%{%'"), 0); q('DELETE FROM mails'); q("DELETE FROM bookings WHERE name LIKE 'S%'");
// Nieuwsbrieven: op de goede dag, één keer, niet via een platform, niet na afmelden en niet bovenop een andere mail
$g = [$stay(43, 50), $stay(42, 49), $stay(33, 40), $stay(26, 33, false), $stay(28, 35), $stay(12, 19), $stay(-1, 6), $stay(-4, 3), $stay(-4, 0), $stay(-1, 6, true, 'Airbnb'), $stay(14, 21), $stay(14, 21)];
q("UPDATE bookings SET auto=',nostory,' WHERE email=?", [$g[10]]); q("INSERT INTO mails(rcpt,subject,body,ok,ts) VALUES(?,'x','x',1,?)", [$g[11], time() - 3600]); send_stories(); send_stories();
ok('nieuwsbrieven', array_map(fn($x) => (string)val("SELECT group_concat(substr(auto,2,7)) FROM bookings WHERE email=?", [$x]), $g), ['', 'story.1', '', '', 'story.2', 'story.3', 'story.4', 'story.5', '', 'story.4', 'nostory', '']);
ok('nieuwsbrief als platte tekst', [(int)val("SELECT count(*) FROM mails WHERE body LIKE '%foto:%' OR body LIKE '%## %' OR body LIKE '%{%'"), (int)val("SELECT count(*) FROM mails WHERE body LIKE '%#verhalen'")], [0, 6]); q('DELETE FROM mails'); q("DELETE FROM bookings WHERE name LIKE 'S%'");
// Gast invullen bij een blokkade van een platform
q("INSERT INTO channels(house,name,url,token) VALUES('28','Airbnb','https://example.com','gx')"); $C = row("SELECT * FROM channels WHERE token='gx'"); $d1 = add_days(today(), 400); $d2 = add_days(today(), 407);
$feed = "BEGIN:VCALENDAR\r\nBEGIN:VEVENT\r\nUID:g1\r\nDTSTART;VALUE=DATE:" . str_replace('-', '', $d1) . "\r\nDTEND;VALUE=DATE:" . str_replace('-', '', $d2) . "\r\nSUMMARY:Reserved\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n"; sync_channel($C, fn() => $feed); $kb = (int)val('SELECT id FROM blocks WHERE channel_id=?', [$C['id']]); $gg = ['name' => 'Gina', 'email' => 'gina@example.com', 'adults' => 2];
ok('gast invullen: fouten', [guest_from_block($kb, ['email' => 'x'] + $gg)['error'], guest_from_block($kb, ['adults' => 0] + $gg)['error'], guest_from_block(99999, $gg)['error']], ['email', 'people', 'taken']);
$gb = guest_from_block($kb, $gg)['booking']; ok('gast invullen', [$gb['source'], $gb['status'], fully_paid($gb), next_payment($gb), guest_from_block($kb, $gg)['error'], array_filter(conflicts(), fn($x) => $x['name'] === 'Gina')], ['Airbnb', 'paid', true, null, 'taken', []]);
$has = fn($c) => str_contains(ical_export($c), str_replace('-', '', $d1)); ok('gast niet terug naar eigen platform', [$has($C), $has(ical_channel(ical_token('28')))], [false, true]);
sync_channel($C, fn() => $feed); ok('nog steeds op het platform', platform_gone($gb), false); q('DELETE FROM mails'); $leeg = "BEGIN:VCALENDAR\r\nEND:VCALENDAR"; sync_channel($C, fn() => $leeg); sync_channel($C, fn() => $leeg);
ok('weg bij het platform: één seintje, dagen blijven dicht', [platform_gone($gb), (int)val("SELECT count(*) FROM mails WHERE subject LIKE 'Kijk even na: Gina%'"), is_free('28', $d1, $d2)], [true, 1, false]);
q("INSERT INTO blocks(house,start,end,label) VALUES('28',?,?,'x')", [add_days($d1, 14), add_days($d2, 14)]); $kb = (int)db()->lastInsertId(); $gm = guest_from_block($kb, ['via' => 'website', 'email' => ''] + $gg)['booking']; ok('eigen blokkade wordt gast', [$gm['source'], val('SELECT 1 FROM blocks WHERE id=?', [$kb]), mail_guest($gm, 'complete')], ['een andere site', false, false]);
q('UPDATE bookings SET start=?,end=? WHERE id=?', [add_days(today(), 2), add_days(today(), 9), $gm['id']]); stay_mails(); stay_mails(); ok('zonder mailadres: seintje aan ons', [(int)val("SELECT count(*) FROM mails WHERE subject='Stuur Gina de sleutelinformatie'"), (int)val("SELECT count(*) FROM mails WHERE rcpt=''")], [1, 0]);
q("DELETE FROM bookings WHERE name='Gina'"); q("DELETE FROM channels WHERE token='gx'"); q('DELETE FROM mails');
// Back-up
set_setting('backup_dir', "$tmp/b"); mkdir("$tmp/b"); foreach ([-31, -29] as $d) touch("$tmp/b/vezelay-" . add_days(today(), $d) . '.sqlite'); $f = nightly_backup();
if ((int)date('G') >= 3) { ok('back-up is compleet', [(int)(new PDO("sqlite:$f"))->query('SELECT count(*) FROM bookings')->fetchColumn(), nightly_backup(), is_file("$tmp/b/vezelay-" . add_days(today(), -29) . '.sqlite'), is_file("$tmp/b/vezelay-" . add_days(today(), -31) . '.sqlite')], [(int)val('SELECT count(*) FROM bookings'), null, true, substr(add_days(today(), -31), -2) === '01']); }
array_map('unlink', glob("$tmp/b/*.sqlite")); rmdir("$tmp/b"); set_setting('backup_dir', '');
// Niet betaald binnen zeven dagen
$set = fn(int $id, int $t) => q('UPDATE bookings SET expires=? WHERE id=?', [$t, $id]); $new = function (int $d, bool $ok = true) use ($who, $get) { $x = create_custom('28', add_days(today(), $d), add_days(today(), $d + 3), 20000, $who)['booking']; set_status($x['id'], 'accepted'); return $get($x['id']); };
$a = $new(200); ok('zeven dagen om te betalen', date('Y-m-d H:i', (int)$a['expires']), add_days(today(), 7) . ' 23:59'); ok('kort dag: voor de aankomst', date('Y-m-d', (int)$new(3)['expires']), add_days(today(), 2));
q('DELETE FROM mails'); $set($a['id'], time() + 3600); tick(); tick(); ok('dag van tevoren alleen bericht aan Koert', [$get($a['id'])['status'], $mails(), $mails(setting('email'))], ['accepted', 0, 1]);
$u = start_checkout($a); $pay($u . $B); q('DELETE FROM mails'); $set($a['id'], time() - 1); tick(); ok('bank nog bezig: niet annuleren', $get($a['id'])['status'], 'accepted'); q("UPDATE payments SET status='expired' WHERE booking_id=?", [$a['id']]);
tick(); tick(); ok('vervallen', [$get($a['id'])['status'], $mails(), $mails(setting('email')), is_free('28', $a['start'], $a['end'])], ['cancelled', 1, 1, true]);
$a = $new(205); $u = start_checkout($a); $set($a['id'], time() - 1); tick(); ok('open betaalpagina gaat dicht', [$get($a['id'])['status'], $st()['s'][basename($u)]['status']], ['cancelled', 'expired']);
$a = $new(210); $u = start_checkout($a); $pay($u); $set($a['id'], time() - 1); tick(); ok('net op tijd betaald blijft staan', $get($a['id'])['status'], 'paid');
$a = $new(220); bank_payment($a['id'], 100, 'n9'); $set($a['id'], time() - 1); tick(); ok('deel betaald vervalt niet vanzelf', $get($a['id'])['status'], 'accepted');
$a = $new(230); start_checkout($a); $set($a['id'], time() - 4 * 86400); putenv('VEZELAY_STRIPE=http://127.0.0.1:1'); $log = ini_set('error_log', '/dev/null'); tick(); ini_set('error_log', (string)$log); putenv("VEZELAY_STRIPE=http://127.0.0.1:$port"); ok('Stripe onbereikbaar: niet annuleren', $get($a['id'])['status'], 'accepted'); tick(); ok('daarna wel', $get($a['id'])['status'], 'cancelled');
$a = $new(240); q("INSERT INTO payments(booking_id,kind,method,cents,status,ref,created) VALUES(?,'down','stripe',1,'open','cs_uitproef',1)", [$a['id']]); $e = ''; try { check_payments(); } catch (RuntimeException $x) { $e = $x->getMessage(); }
connect_stripe('sk_live_goed'); check_payments(); $u = start_checkout($a); connect_stripe('sk_live_goed'); ok('van proef naar echt', [$e, is_string($u), start_checkout($a) === $u], ['Stripe: No such session', true, true]);
ok('SIRET', [siret_ok('73282932000074'), siret_ok('73282932000075'), siret_ok('7328293200007')], [true, false, false]);
// Ingelogd blijven en de knop in de mail
$pwd = setting('password'); set_setting('password', password_hash('oud', PASSWORD_DEFAULT)); $k1 = stay_new(); $k2 = stay_new(); q('UPDATE logins SET until=1 WHERE hash=?', [stay_hash($k2)]);
ok('ingelogd blijven', [stay_ok($k1), stay_ok($k2), stay_ok(''), stay_ok('x'), (int)val('SELECT COUNT(*) FROM logins WHERE hash=?', [$k1])], [true, false, false, false, 0]); set_setting('password', password_hash('nieuw', PASSWORD_DEFAULT)); ok('nieuw wachtwoord logt uit', stay_ok($k1), false); set_setting('password', $pwd);
$x = mail_owner_html('Test', "<b>Jan</b>\nhoi\n\n" . abs_url('beheer/boeking/7')); ok('knop in de mail', [str_contains($x, '<b>'), substr_count($x, 'href="' . abs_url('beheer/boeking/7') . '"')], [false, 1]);
$mb = ['id' => 0, 'token' => 'tk', 'house' => '28', 'start' => add_days(today(), 12), 'end' => add_days(today(), 19), 'name' => 'Jan <script>', 'expires' => time(), 'contract' => "Beste\n\n## Kosten\n- Huur", 'total' => 57400, 'borg' => 10000, 'quote' => json_encode([['k' => 'cleaning', 'n' => 1, 'cents' => 7400]])]; $miss = [];
foreach (array_keys(LANGS) as $l) foreach (['requested', 'accepted', 'paid', 'complete', 'rest', 'late', 'arrive', 'story.1', 'story.2', 'story.3', 'story.4', 'story.5', 'after', 'refund', 'declined', 'cancelled', 'unpaid'] as $k) {
    $h = mail_guest_html(['lang' => $l] + $mb, $k, ['name' => $mb['name'], 'house' => 'H', 'from' => 'F', 'to' => 'T', 'left' => 'L', 'restdate' => 'R', 'hours' => '48', 'paydate' => 'P', 'link' => abs_url("$l/b/tk"), 'phone' => '1', 'got' => 'G', 'amount' => 'A', 'reason' => 'B', 'eigen' => 1, 'mail' => 1]);
    preg_match_all('#assets/mail/([\w-]+\.jpg)#', $h, $im); foreach ($im[1] as $f) if (!is_file(ROOT . "/public/assets/mail/$f")) $miss[] = "$k $f";
    if (str_contains($h, '<script') || preg_match('/>[^<]*(\{\w|mail\.\w|\x02)/', preg_replace('#<style>.*?</style>#s', '', $h)) || strlen($h) > 60000 || (in_array($k, ['late', 'declined', 'cancelled', 'unpaid', 'refund'], true) && $im[1])) $miss[] = "$l $k";
}
ok('opmaak van alle gastmails', $miss, []);
// Oude database krijgt de nieuwe kolommen en houdt zijn gegevens
$old = new PDO("sqlite:$tmp/oud.sqlite", null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]); $old->exec("CREATE TABLE settings(k TEXT PRIMARY KEY, v TEXT); INSERT INTO settings VALUES('wood','999'),('cancel_published','1'); CREATE TABLE bookings(id INTEGER PRIMARY KEY, name TEXT); INSERT INTO bookings VALUES(1,'Oud'); CREATE TABLE reviews(id INTEGER PRIMARY KEY, body TEXT)");
$seedrev = (require __DIR__ . '/../seed/data.php')['reviews']; foreach ([$seedrev[0][2], 'Eigen review'] as $x) $old->prepare('INSERT INTO reviews(body) VALUES(?)')->execute([$x]); migrate($old); migrate($old);
ok('bekende reviews krijgen hun vertaling, eigen reviews niet', array_map(fn($x) => array_keys(json_decode($x, true)), $old->query('SELECT tr FROM reviews ORDER BY id')->fetchAll(PDO::FETCH_COLUMN)), [['en', 'de', 'fr'], []]);
ok('oude database bijgewerkt', [$old->query('SELECT name,contract,settled FROM bookings')->fetch(PDO::FETCH_NUM), $old->query("SELECT v FROM settings WHERE k='wood'")->fetchColumn(), $old->query("SELECT COUNT(*) FROM settings WHERE k='cancel_published'")->fetchColumn()], [['Oud', '', 0], '999', 0]);
ok('databaseversie klopt met migrate()', (int)$old->query('PRAGMA user_version')->fetchColumn(), DB_VERSION);
$groups = array_merge(...array_map('array_keys', array_values((function () { $s = file_get_contents(__DIR__ . '/../src/admin.php'); preg_match('/const GROUPS = (\[.*?\]\]);/s', $s, $m); return eval("return $m[1];"); })())));
ok('alle teksten staan in het beheer', array_values(array_diff(array_unique(array_map(fn($k) => explode('.', (string)$k)[0], array_keys(default_texts('nl')))), array_map('strval', $groups))), []);
// Zon en maan boven Saint-Père
$at = fn(string $s) => sky(strtotime($s)); $hm = fn(int $x) => date('H:i', $x);
ok('delen van de dag', array_map(fn($s) => $at($s)['part'], ['2026-12-22T12:00', '2026-12-22T16:35', '2026-12-22T17:10', '2026-12-22T23:00', '2026-12-22T04:00', '2027-06-24T21:00']), ['day', 'gold', 'dusk', 'night', 'night', 'day']);
ok('zonnestand juni', [$hm($at('2027-06-24T12:00')['noon']), $at('2027-06-24T12:00')['sun'], $at('2027-07-22T12:00')['day'], $at('2027-05-01T12:00')['day']], ['13:47', true, 'mary', null]);
ok('volle en nieuwe maan', [$at('2026-12-24T02:00')['full'], $at('2026-12-20T02:00')['full'], abs(moon_phase(strtotime('2027-08-02T12:00')) - .5) > .45], [true, false, true]);
$bad3 = []; foreach (['2026-12-22T23:00', '2027-08-12T23:30', '2027-04-10T12:00', '2027-01-05T17:20'] as $s) { $h = sky_layer($at($s)); if ($h === '') { $bad3[] = $s; continue; } if (!simplexml_load_string(base64_decode(explode('"', explode('base64,', $h)[1])[0]))) $bad3[] = "stuk $s"; if (str_contains(sky_line(strtotime($s)), '{')) $bad3[] = "zin $s"; } ok('luchtlaag', $bad3, ['2027-04-10T12:00']);
$_GET['nu'] = "2027-06-24T13:45"; $a = sky_now(); $_GET['nu'] = '<x>'; $b2 = sky_now(); $_GET['nu'] = ['a']; $c2 = sky_now(); unset($_GET['nu']); ok('vooruitkijken', [date('Y-m-d H:i', $a), abs($b2 - time()) < 3, abs($c2 - time()) < 3], ['2027-06-24 13:45', true, true]);
// Vindbaarheid
$long = []; $rest = []; foreach (array_keys(LANGS) as $l) { $x = default_texts($l); foreach (array_merge(array_map(fn($p) => "seo.$p", array_keys(SLUGS['nl'])), array_map(fn($i) => "seo.story$i", array_keys(STORY_PAGES)), array_map(fn($i) => "seo.tip-$i", array_keys(TIP_PAGES))) as $k) { if (in_array($k, ['seo.terms', 'seo.privacy'], true)) continue; $a = mb_strlen($x["$k.title"] ?? ''); $b = mb_strlen($x["$k.desc"] ?? ''); if ($a < 20 || $a > 62 || $b < 70 || $b > 160) $long[] = "$l $k $a $b"; }
    foreach (array_keys(STORY_PAGES) as $i) { $full = t("story.$i.body", ['name' => 'Jan', 'mail' => 1], $l); $web = t("story.$i.body", ['name' => '', 'mail' => 0], $l); if (str_contains($full . $web, '{') || str_contains($full . $web, '|}')) $rest[] = "$l $i"; if (in_array($i, [1, 3], true) && mb_strlen($web) >= mb_strlen($full) - 10) $rest[] = "$l $i mailzin"; } }
ok('titels en omschrijvingen passen in Google', $long, []); ok('verhalen zonder mailzinnen', $rest, []);
ok('sitemap', [substr_count($m = sitemap(), '<url>'), (bool)simplexml_load_string($m)], [4 * (count(SLUGS['nl']) + count(STORY_PAGES) + count(TIP_PAGES)), true]);
$ld = fn($p) => json_decode(strip_tags(seo_data($p, null, 'https://x.nl/a', 'https://x.nl/b.jpg')), true)['@graph'][0]; ok('geen plek zonder coördinaten', isset($ld('26')['latitude']), false); set_setting('geo_26', '47.12345,3.12345'); ok('plek van het huis', [$ld('26')['latitude'], $ld('26')['containsPlace']['occupancy']['maxValue']], [47.12345, (int)setting('max_people')]);
$bad2 = []; foreach (array_keys(LANGS) as $l) foreach (array_keys(TIP_PAGES) as $k) { $b = t("tip.$k.body", tip_vars($l), $l); preg_match_all('/\(page:(\w+)/', $b, $m); foreach ($m[1] as $p) if (!isset(TIP_PAGES[$p]) && !isset(SLUGS['nl'][$p])) $bad2[] = "$l $k $p"; if (str_contains(rich($b), '<br>- ')) $bad2[] = "$l $k lijst"; if (preg_match('/\{\w/', $b) || mb_strlen($b) < 900) $bad2[] = "$l $k"; }
ok('tipspagina\'s compleet en links kloppen', $bad2, []);
$gone = []; foreach (OLD_PAGES as $l => $list) foreach ($list as $o => $to) { [$p] = explode('#', $to); if (!isset(TIP_PAGES[$p]) && !isset(SLUGS['nl'][$p])) $gone[] = "$l $o"; }
ok('oude eetpagina\'s gaan naar de restaurants', [old_page('eten'), old_page('e/eat'), old_page('d/essen'), old_page('f/manger')], [tip_url('eat', 'nl'), tip_url('eat', 'en'), tip_url('eat', 'de'), tip_url('eat', 'fr')]);
ok('vet in teksten', rich('**[A](page:eat)** <b> **c**'), '<p><strong><a href="' . tip_url('eat') . '">A</a></strong> &lt;b&gt; <strong>c</strong></p>');
ok('oude pdf\'s en plugin-adressen', [old_page("inhoud/89_guide de pêche dans l'Yonne_2011.pdf"), old_page('wp-content/uploads/2018/11/Vertrek-28.pdf'), old_page('wp-content/plugins/helpie-faq/'), old_page('f/wp-content/plugins/helpie-faq/includes/')], [tip_url('do', 'nl'), url('nl/praktisch#house'), url('nl/vragen'), url('fr/questions')]);
ok('oude adressen wijzen naar bestaande pagina\'s', [$gone, old_page('e/vezelay'), old_page('markten'), old_page('faq/boodschappen'), old_page('onzin')], [[], url('en/vezelay'), tip_url('market', 'nl'), tip_url('market', 'nl'), null]);
// Voorpagina in vier talen
$bad4 = []; foreach (array_keys(LANGS) as $l) { lang($l); $h = (function () { $page = 'home'; ob_start(); require ROOT . '/templates/home.php'; return ob_get_clean(); })();
    $x = new DOMDocument(); @$x->loadHTML('<?xml encoding="utf-8">' . $h); $xp = new DOMXPath($x); $c = fn($q) => $xp->query($q)->length;
    $got = [$c('//*[@id="vergelijk"]//tbody/tr'), $c('//*[@id="vergelijk"]//tbody/tr/td'), $c('//section[@class="duo"]/article'), $c('//section[@class="duo"]//img'), $c('//div[contains(@class,"verh")]/a'), $c('//div[contains(@class,"tips")]/a')];
    if ($got !== [9, 18, 2, 6, count(STORY_PAGES), 4]) $bad4[] = "$l " . json_encode($got);
    if (preg_match('/\{\w+\}|>(cmp|home|house|season|river|tip|stories|reviews|hero|koert)\.[\w.]+</', $h, $m)) $bad4[] = "$l $m[0]"; if (!str_contains($h, e(t('cmp.toilet.28')))) $bad4[] = "$l toilet"; }
lang('nl'); ok('voorpagina compleet in vier talen', $bad4, []);
// Reviews: vertaald als het kan, anders het Nederlands met de juiste taalcode
$rv = function (string $l) { lang($l); $page = 'home'; ob_start(); require ROOT . '/templates/home.php'; preg_match('#<section class="reviews">.*?</section>#s', ob_get_clean(), $m); lang('nl'); return $m[0]; };
ok('alle reviews vertaald', array_filter($seedrev, fn($r) => array_keys(array_filter($r[3] ?? [])) !== ['en', 'de', 'fr']), []);
ok('reviews in de taal van de bezoeker', array_map(fn($l) => [str_contains($h = $rv($l), e($seedrev[0][3][$l] ?? $seedrev[0][2])), str_contains($h, 'lang="nl"'), str_contains($h, e(t('reviews.src.tr', [], $l)))], array_keys(LANGS)), [[true, false, false], [true, false, true], [true, false, true], [true, false, true]]);
q("UPDATE reviews SET tr='{}'"); ok('zonder vertaling blijft het Nederlands', [substr_count($h = $rv('de'), 'lang="nl"'), str_contains($h, e($seedrev[0][2])), str_contains($h, e(t('reviews.src', [], 'de')) . '.')], [4, true, true]);
echo $bad ? "$bad van $n fout\n" : "Alle $n tests goed\n"; exit($bad ? 1 : 0);
