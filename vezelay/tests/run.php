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
ok('aanbetaling 25%', quote('26', $sat, 1, ['adults' => 2])['down'], (int)round((60000 + 7400 + 1232) * .25));
ok('2 weken telt op', quote('26', $sat, 2, ['adults' => 2])['total'], 130000 + 7400 + 88 * 28);
foreach ([[2, 2, [0, 0]], [3, 0, [0, 0]], [4, 0, [1, 0]], [3, 1, [0, 1]], [2, 3, [0, 1]], [4, 2, [2, 0]], [5, 0, [2, 0]]] as [$a, $c, $x]) ok("extra bij $a+$c", extra_people($a, $c), $x);
ok('alleen in rustige week', quote('26', $w(2), 1, ['adults' => 1])['lines'][0]['cents'], 35000);
ok('alleen in drukke week', quote('26', $sat, 1, ['adults' => 1])['lines'][0]['cents'], 60000);
ok('linnen', quote('26', $sat, 1, ['adults' => 2, 'sheets_single' => 2, 'sheets_double' => 1, 'kitchen' => 1, 'towels' => 2])['total'], 60000 + 7400 + 1232 + 2000 + 2000 + 700 + 2000);
ok('negatief linnen telt niet', quote('26', $sat, 1, ['adults' => 2, 'towels' => -5])['total'], 68632);
ok('borg zomer', quote('26', $sat, 1, ['adults' => 2])['borg'], 10000);
ok('stookweek', [is_heating_week('2027-01-02'), is_heating_week('2027-04-10'), is_heating_week('2027-04-17'), is_heating_week('2027-09-11'), is_heating_week('2027-09-18')], [true, true, false, false, true]);
foreach ([['99', $sat, 1, 2, 'house'], ['26', add_days($sat, 1), 1, 2, 'date'], ['26', 'x', 1, 2, 'date'], ['26', '2020-01-04', 1, 2, 'date'], ['26', $sat, 9, 2, 'date'], ['26', $sat, 1, 8, 'people'], ['26', $sat, 1, 0, 'people'], ['26', $w(3), 2, 2, 'noprice']] as [$h, $d, $k, $a, $e]) ok("fout $e", quote($h, $d, $k, ['adults' => $a])['error'] ?? null, $e);

$b = create_booking('26', $sat, 1, $who)['booking'];
ok('nieuwe aanvraag', $b['status'], 'requested'); ok('week bezet', is_free('26', $sat, $w(1)), false); ok('ander huis vrij', is_free('28', $sat, $w(1)), true); ok('aansluitende week vrij', is_free('26', $w(1), $w(2)), true);
ok('dubbel geweigerd', create_booking('26', $sat, 1, $who)['error'] ?? null, 'taken');
ok('goedkeuren kan pas na instellen', set_status($b['id'], 'accepted'), 'setup'); set_setting('iban', 'X'); set_setting('cancel_published', '1');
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
ok('niet terug naar zelfde platform', substr_count(ical_export($A), 'BEGIN:VEVENT'), 1); ok('wel naar ander platform', substr_count(ical_export($B), 'BEGIN:VEVENT'), 2); ok('geen gastnaam in agenda', str_contains(ical_export($B), 'Test'), false);
ok('lege agenda geeft vrij', [sync_channel($A, fn() => "BEGIN:VCALENDAR\r\nEND:VCALENDAR"), is_free('26', $w(2), $w(3))], [true, true]);
ok('interne adressen geweigerd', [safe_url('http://127.0.0.1/'), safe_url('http://169.254.169.254/'), safe_url('file:///etc/passwd')], [null, null, null]);
ok('link in tekst', rich('[a](https://x.nl/?a=1&b=2) [b](javascript:x)'), '<p><a href="https://x.nl/?a=1&amp;b=2" rel="noopener">a</a> [b](javascript:x)</p>');
ok('link naar eigen pagina', [rich('[a](page:practical#shop)'), rich('[a](page:bestaatniet)')], ['<p><a href="' . e(page_url('practical')) . '#shop">a</a></p>', '<p>a</p>']);
$tk = array_map(fn($l) => array_keys(default_texts($l)), array_keys(LANGS)); ok('zelfde tekstsleutels in alle talen', [array_diff($tk[0], $tk[1]), array_diff($tk[0], $tk[2]), array_diff($tk[0], $tk[3])], [[], [], []]);
ok('html ontsnapt', rich("<script>x</script>"), '<p>&lt;script&gt;x&lt;/script&gt;</p>');
ok('afzender zonder komma of accent', preg_match('/^[A-Za-z ]+ <info@vezelay\.eu>$/', mail_from('info@vezelay.eu')), 1);
ok('week en weken', array_map(fn($x) => t('line.rent', ['n' => $x[1]], $x[0]), [['nl', 1], ['nl', 2], ['en', 1], ['en', 3], ['de', 1], ['de', 2], ['fr', 1], ['fr', 2]]), ['Huur, 1 week', 'Huur, 2 weken', 'Rent, 1 week', 'Rent, 3 weeks', 'Miete, 1 Woche', 'Miete, 2 Wochen', 'Loyer, 1 semaine', 'Loyer, 2 semaines']);
foreach (array_keys(LANGS) as $l) { lang($l); $f = faq_items(); ok("alle vragen gevuld en ingedeeld ($l)", [array_keys($f), array_sum(array_map('count', $f)), preg_match('/page:|\{/', implode('', array_map(fn($x) => rich($x['a']), array_merge(...array_values($f)))))], [FAQ_CATS, count(faq_seed()), 0]); ok("elf beelden met plek ($l)", [count($c = table_rows(t('vez.capitals'), 4)), count(array_filter($c, fn($x) => preg_match('/^[LR][1-9]$/', $x[0]))), count(array_filter($c, fn($x) => $x[1] && $x[2] && $x[3]))], [11, 9, 11]); } lang('nl');
$s = require __DIR__ . '/../seed/data.php'; ok('alle foto\'s bestaan', array_filter($s['photos'], fn($p) => !is_file(ROOT . "/public/assets/img/$p[1]-1800.webp") || !is_file(ROOT . "/public/assets/img/$p[1]-720.webp") || count($p[2]) !== 4), []); ok('53 prijsweken', count($s['prices']), 53); ok('steekproef prijzen', [$s['prices']['2027-04-24'], $s['prices']['2027-07-17'], $s['prices']['2027-08-21'], $s['prices']['2027-10-30'], $s['prices']['2027-12-25'], $s['prices']['2028-01-01']], [695, 1145, 825, 545, 595, 565]);
echo $bad ? "$bad van $n fout\n" : "Alle $n tests goed\n"; exit($bad ? 1 : 0);
