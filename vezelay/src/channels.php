<?php
declare(strict_types=1);

const UID_SUFFIX = '@vezelay.eu';

/** @return array<int,array{uid:string,start:string,end:string,label:string}> */
function ical_parse(string $ics): array {
    $ics = preg_replace('/\r?\n[ \t]/', '', $ics); $out = [];
    preg_match_all('/BEGIN:VEVENT(.*?)END:VEVENT/s', $ics, $m);
    foreach ($m[1] as $ev) {
        $f = [];
        foreach (preg_split('/\r?\n/', trim($ev)) as $l) if (preg_match('/^([A-Z-]+)((?:;[^:]*)?):(.*)$/', $l, $x)) $f[$x[1]] ??= $x[3];
        if (strtoupper($f['STATUS'] ?? '') === 'CANCELLED' || !preg_match('/^(\d{4})(\d\d)(\d\d)/', $f['DTSTART'] ?? '', $a)) continue;
        $s = "$a[1]-$a[2]-$a[3]";
        $e = preg_match('/^(\d{4})(\d\d)(\d\d)/', $f['DTEND'] ?? '', $b) ? "$b[1]-$b[2]-$b[3]" : null;
        if (!$e && preg_match('/^P(\d+)([DW])$/', $f['DURATION'] ?? '', $d)) $e = add_days($s, (int)$d[1] * ($d[2] === 'W' ? 7 : 1));
        if (!valid_date($s)) continue;
        if (!$e || !valid_date($e) || $e <= $s) $e = add_days($s, 1);
        $out[] = ['uid' => $f['UID'] ?? "$s-$e", 'start' => $s, 'end' => $e, 'label' => clean_line(stripcslashes($f['SUMMARY'] ?? ''))];
    }
    return $out;
}
/** Agenda voor een platform: alles behalve wat van dat platform zelf kwam. Zonder gastgegevens. */
/** Vaste, niet te raden link met alle bezette dagen van een huis. */
function ical_token(string $house): string { return substr(hash_hmac('sha256', $house, setting('ical_key')), 0, 32); }
function ical_channel(string $token): ?array {
    foreach (HOUSES as $h => $_) if (setting('ical_key') !== '' && hash_equals(ical_token((string)$h), $token)) return ['house' => (string)$h, 'id' => 0];
    return row('SELECT * FROM channels WHERE token=?', [$token]);
}
function ical_export(array $ch): string {
    expire_requests();
    $r = rows("SELECT 'b'||id id,start,end FROM bookings WHERE house=? AND end>=? AND (channel_id IS NULL OR channel_id<>?) AND status IN " . HOLDING . " UNION ALL SELECT 'k'||id,start,end FROM blocks WHERE house=? AND end>=? AND (channel_id IS NULL OR channel_id<>?)", [$ch['house'], today(), $ch['id'], $ch['house'], today(), $ch['id']]);
    $o = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//vezelay.eu//Beschikbaarheid//NL', 'CALSCALE:GREGORIAN'];
    foreach ($r as $x) array_push($o, 'BEGIN:VEVENT', 'UID:' . $x['id'] . UID_SUFFIX, 'DTSTAMP:' . gmdate('Ymd\THis\Z'), 'DTSTART;VALUE=DATE:' . str_replace('-', '', $x['start']), 'DTEND;VALUE=DATE:' . str_replace('-', '', $x['end']), 'SUMMARY:Bezet', 'END:VEVENT');
    $o[] = 'END:VCALENDAR';
    return implode("\r\n", $o) . "\r\n";
}
/** Alleen http(s) naar openbare adressen. Geeft [url, "host:poort:ip"] of null. */
function safe_url(string $u): ?array {
    $p = parse_url($u);
    if (!$p || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host'])) return null;
    $ip = filter_var($p['host'], FILTER_VALIDATE_IP) ? $p['host'] : gethostbyname($p['host']);
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) return null;
    return [$u, $p['host'] . ':' . ($p['port'] ?? ($p['scheme'] === 'https' ? 443 : 80)) . ':' . $ip];
}
function fetch_feed(string $u): string {
    for ($i = 0; $i < 4; $i++) {
        $s = safe_url($u) ?? throw new RuntimeException('Dit adres mag niet of bestaat niet');
        $c = curl_init($u);
        curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_TIMEOUT => 8, CURLOPT_RESOLVE => [$s[1]], CURLOPT_USERAGENT => 'Calendar sync', CURLOPT_MAXFILESIZE => 3000000]);
        $b = curl_exec($c); $code = curl_getinfo($c, CURLINFO_RESPONSE_CODE); $next = curl_getinfo($c, CURLINFO_REDIRECT_URL); $err = curl_error($c);
        if ($b === false) throw new RuntimeException("Geen verbinding: $err");
        if ($code >= 300 && $code < 400 && $next) { $u = $next; continue; }
        if ($code !== 200) throw new RuntimeException("Platform gaf code $code");
        return $b;
    }
    throw new RuntimeException('Te veel doorverwijzingen');
}
/** Haalt een feed op en vervangt de blokkades in één keer. Bij een fout blijft alles staan. */
function sync_channel(array $ch, ?callable $fetch = null): bool {
    if ($ch['url'] === '') return true;
    q('UPDATE channels SET last_try=? WHERE id=?', [time(), $ch['id']]);
    try {
        $ics = ($fetch ?? 'fetch_feed')($ch['url']);
        if (!str_contains($ics, 'BEGIN:VCALENDAR') || !str_contains($ics, 'END:VCALENDAR')) throw new RuntimeException('Dit is geen volledige iCal-agenda');
        $ev = array_filter(ical_parse($ics), fn($x) => !str_ends_with($x['uid'], UID_SUFFIX) && $x['end'] >= today());
        db()->exec('BEGIN IMMEDIATE');
        try {
            q('DELETE FROM blocks WHERE channel_id=?', [$ch['id']]);
            foreach ($ev as $x) q('INSERT INTO blocks(house,start,end,label,uid,channel_id) VALUES(?,?,?,?,?,?)', [$ch['house'], $x['start'], $x['end'], $x['label'], $x['uid'], $ch['id']]);
            q("UPDATE channels SET last_ok=?, error='' WHERE id=?", [time(), $ch['id']]);
            db()->exec('COMMIT');
        } catch (Throwable $x) { db()->exec('ROLLBACK'); throw $x; }
        foreach (rows("SELECT * FROM bookings WHERE channel_id=? AND status='paid' AND start>?", [$ch['id'], today()]) as $b) if (platform_gone($b) && once($b, 'weg')) mail_owner("Kijk even na: {$b['name']} via {$ch['name']}", "{$b['name']} staat bij jou in huis {$b['house']} van " . fmt_date($b['start'], true, 'nl') . ' tot ' . fmt_date($b['end'], true, 'nl') . ", maar niet meer op die dagen in de agenda van {$ch['name']}. Waarschijnlijk is de boeking daar geannuleerd of verschoven.\n\nKlopt dat? Annuleer hem dan ook hier, dan komen de dagen weer vrij. Tot die tijd krijgt de gast geen mails van ons.\n\n" . abs_url("beheer/boeking/{$b['id']}"));
        return true;
    } catch (RuntimeException $x) {
        q('UPDATE channels SET error=? WHERE id=?', [clean_line($x->getMessage(), 200), $ch['id']]);
        return false;
    }
}
function sync_all(int $olderThan = 0, ?string $house = null): void {
    foreach (rows("SELECT * FROM channels WHERE url<>'' AND COALESCE(last_try,0)<=?" . ($house ? ' AND house=?' : ''), $house ? [time() - $olderThan, $house] : [time() - $olderThan]) as $c) sync_channel($c);
}
/** Gast van een platform die daar niet meer op deze dagen staat. */
function platform_gone(array $b): bool { return $b['channel_id'] && $b['start'] > today() && !val('SELECT 1 FROM blocks WHERE channel_id=? AND house=? AND start=? AND end=?', [$b['channel_id'], $b['house'], $b['start'], $b['end']]); }
/** Blokkades waar nog geen gast bij is ingevuld. */
const NO_GUEST = "NOT EXISTS(SELECT 1 FROM bookings x WHERE x.status='paid' AND x.channel_id=k.channel_id AND x.house=k.house AND x.start=k.start AND x.end=k.end)";
/** Maakt van een blokkade een boeking met gastgegevens. Het geld loopt via het platform. Een blokkade van het platform zelf blijft staan, want die komt toch steeds terug. */
function guest_from_block(int $id, array $g): array {
    if (clean_line((string)($g['name'] ?? '')) === '') return ['error' => 'name']; if (clean_line((string)($g['email'] ?? '')) !== '' && ($e = guest_error($g))) return ['error' => $e];
    $a = (int)($g['adults'] ?? 0); $c = (int)($g['children'] ?? 0); if ($a < 1 || $c < 0 || $a + $c > (int)setting('max_people')) return ['error' => 'people'];
    $s = fn(string $k, int $n = 120) => clean_line((string)($g[$k] ?? ''), $n);
    db()->exec('BEGIN IMMEDIATE');
    try {
        $k = row('SELECT k.*,c.name channel FROM blocks k LEFT JOIN channels c ON c.id=k.channel_id WHERE k.id=? AND k.end>? AND ' . NO_GUEST, [$id, today()]);
        if (!$k || val('SELECT 1 FROM bookings WHERE house=? AND start<? AND end>? AND status IN ' . HOLDING, [$k['house'], $k['end'], $k['start']])) { db()->exec('ROLLBACK'); return ['error' => 'taken']; }
        $via = $k['channel'] ?? $s('via', 40); if ($via === '' || in_array(strtolower($via), OWN, true)) $via = 'een andere site';
        q("INSERT INTO bookings(token,house,start,end,adults,children,name,email,phone,lang,status,source,quote,total,down,borg,created,channel_id) VALUES(?,?,?,?,?,?,?,?,?,?,'paid',?,'[]',0,0,0,?,?)",
            [bin2hex(random_bytes(16)), $k['house'], $k['start'], $k['end'], $a, $c, $s('name'), $s('email'), $s('phone', 40), isset(LANGS[$g['lang'] ?? '']) ? $g['lang'] : 'nl', $via, time(), $k['channel_id']]);
        $new = (int)db()->lastInsertId(); if (!$k['channel_id']) q('DELETE FROM blocks WHERE id=?', [$id]);
        db()->exec('COMMIT');
    } catch (Throwable $x) { db()->exec('ROLLBACK'); throw $x; }
    return ['booking' => row('SELECT * FROM bookings WHERE id=?', [$new])];
}
/** Weken waarin een eigen boeking botst met een platform. */
function conflicts(): array {
    return rows('SELECT b.id,b.name,b.house,b.start,b.end,k.start kstart,k.end kend,c.name channel FROM bookings b JOIN blocks k ON k.house=b.house AND k.start<b.end AND k.end>b.start LEFT JOIN channels c ON c.id=k.channel_id WHERE b.end>=? AND (b.channel_id IS NULL OR k.channel_id IS NULL OR b.channel_id<>k.channel_id) AND b.status IN ' . HOLDING, [today()]);
}

function api(string $method, array $path): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $out = function (mixed $d, int $code = 200): never { http_response_code($code); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; };
    $in = $method === 'GET' ? $_GET : (json_decode((string)file_get_contents('php://input'), true) ?: []);
    $s = fn(string $k, string $d = '') => is_scalar($in[$k] ?? null) ? (string)$in[$k] : $d;
    $r = $path[0] ?? ''; $id = (int)($path[1] ?? 0);
    if ($method === 'GET' && $r === 'houses') $out(array_map(fn($h) => ['id' => (string)$h, 'name' => house_name((string)$h, 'nl'), 'max_people' => (int)setting('max_people')], array_keys(HOUSES)));
    if ($method === 'GET' && $r === 'prices') $out(array_map(fn($p) => ['from' => $p['start'], 'to' => add_days($p['start'], 7), 'price' => $p['cents'] / 100], rows('SELECT * FROM prices WHERE start>=? ORDER BY start', [today()])));
    if ($method === 'GET' && $r === 'availability') {
        $h = $s('house'); $a = $s('from', today()); $b = $s('to', add_days(today(), 365));
        if (!isset(HOUSES[$h]) || !valid_date($a) || !valid_date($b)) $out(['error' => 'house, from en to (jjjj-mm-dd) nodig'], 422);
        $out(['house' => $h, 'from' => $a, 'to' => $b, 'busy' => array_map(fn($x) => ['from' => $x['start'], 'to' => $x['end']], busy($h, $a, $b))]);
    }
    if ($method === 'GET' && $r === 'quote') {
        lang($s('lang', 'nl'));
        $x = quote($s('house'), $s('from'), (int)$s('weeks', '1'), $in);
        if (isset($x['error'])) $out(['error' => $x['error'], 'message' => t('err.' . $x['error'])], 422);
        $out($x + ['free' => is_free($s('house'), $s('from'), $x['end']), 'html' => quote_html($x)]);
    }
    $hd = array_change_key_case(function_exists('getallheaders') ? getallheaders() : []); // Apache geeft Authorization niet altijd door in $_SERVER
    $key = $_SERVER['HTTP_X_API_KEY'] ?? preg_replace('/^Bearer\s+/i', '', $_SERVER['HTTP_AUTHORIZATION'] ?? $hd['authorization'] ?? '');
    $k = $key !== '' ? row('SELECT id FROM api_keys WHERE hash=?', [hash('sha256', $key)]) : null;
    if (!$k) $out(['error' => 'Geldige API-sleutel nodig'], 401);
    q('UPDATE api_keys SET used=? WHERE id=?', [time(), $k['id']]);
    $pub = fn($b) => ['id' => (int)$b['id'], 'house' => $b['house'], 'from' => $b['start'], 'to' => $b['end'], 'status' => $b['status'], 'source' => $b['source'], 'name' => $b['name'], 'email' => $b['email'], 'phone' => $b['phone'], 'adults' => (int)$b['adults'], 'children' => (int)$b['children'], 'total' => $b['total'] / 100];
    if ($method === 'GET' && $r === 'bookings') { expire_requests(); $out(array_map($pub, rows('SELECT * FROM bookings WHERE end>=? ORDER BY start', [valid_date($s('from')) ? $s('from') : today()]))); }
    if ($method === 'POST' && $r === 'bookings' && !$id) {
        sync_all(300, $s('house'));
        $x = create_booking($s('house'), $s('from'), (int)$s('weeks', '1'), $in, 'paid', clean_line($s('source', 'api'), 40));
        $out(isset($x['error']) ? ['error' => $x['error'], 'message' => t('err.' . $x['error'])] : $pub($x['booking']), isset($x['error']) ? ($x['error'] === 'taken' ? 409 : 422) : 201);
    }
    if ($method === 'POST' && $r === 'bookings' && ($path[2] ?? '') === 'cancel') { $x = set_status($id, 'cancelled', false); $out($x ? ['error' => $x] : ['ok' => true], $x ? 409 : 200); }
    if ($method === 'GET' && $r === 'blocks') $out(rows('SELECT id,house,start "from",end "to",label,uid FROM blocks WHERE end>=? ORDER BY start', [today()]));
    if ($method === 'POST' && $r === 'blocks') {
        $h = $s('house'); $a = $s('from'); $b = $s('to');
        if (!isset(HOUSES[$h]) || !valid_date($a) || !valid_date($b) || $b <= $a) $out(['error' => 'house, from en to (jjjj-mm-dd) nodig'], 422);
        db()->exec('BEGIN IMMEDIATE');
        if (!is_free($h, $a, $b)) { db()->exec('ROLLBACK'); $out(['error' => 'taken'], 409); }
        q('INSERT INTO blocks(house,start,end,label,uid) VALUES(?,?,?,?,?)', [$h, $a, $b, clean_line($s('label', 'API')), clean_line($s('uid'))]);
        $new = (int)db()->lastInsertId(); db()->exec('COMMIT');
        $out(['id' => $new], 201);
    }
    if ($method === 'DELETE' && $r === 'blocks' && $id) { $n = q('DELETE FROM blocks WHERE id=? AND channel_id IS NULL', [$id])->rowCount(); $out($n ? ['ok' => true] : ['error' => 'Niet gevonden'], $n ? 200 : 404); }
    $out(['error' => 'Onbekend adres'], 404);
}
