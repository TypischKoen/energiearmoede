<?php
declare(strict_types=1);

const HOLDING = "('requested','accepted','paid')";

function expire_requests(): void {
    q("UPDATE bookings SET status='expired' WHERE status='requested' AND expires < ?", [time()]);
}
function is_free(string $h, string $a, string $b, int $except = 0): bool {
    expire_requests();
    return !val('SELECT 1 FROM bookings WHERE house=? AND start<? AND end>? AND id<>? AND status IN ' . HOLDING, [$h, $b, $a, $except])
        && !val('SELECT 1 FROM blocks WHERE house=? AND start<? AND end>?', [$h, $b, $a]);
}
/** Alle bezette periodes: [['start','end'], ...] */
function busy(string $h, string $a, string $b): array {
    expire_requests();
    return rows('SELECT start,end FROM bookings WHERE house=? AND start<? AND end>? AND status IN ' . HOLDING . ' UNION SELECT start,end FROM blocks WHERE house=? AND start<? AND end>? ORDER BY start', [$h, $b, $a, $h, $b, $a]);
}
function clean_line(string $s, int $max = 120): string { return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? ''), 0, $max); }

/** @return array{error?:string,booking?:array} */
function create_booking(string $house, string $from, int $weeks, array $g, string $status = 'requested', string $source = 'website'): array {
    $name = clean_line((string)($g['name'] ?? '')); $email = clean_line((string)($g['email'] ?? ''));
    if ($name === '') return ['error' => 'name'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return ['error' => 'email'];
    $quote = quote($house, $from, $weeks, $g);
    if (isset($quote['error'])) return $quote;
    $lang = isset(LANGS[$g['lang'] ?? '']) ? $g['lang'] : 'nl';
    db()->exec('BEGIN IMMEDIATE');
    try {
        if (!is_free($house, $from, $quote['end'])) { db()->exec('ROLLBACK'); return ['error' => 'taken']; }
        q('INSERT INTO bookings(token,house,start,end,adults,children,name,email,phone,message,lang,status,source,quote,total,down,borg,expires,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [bin2hex(random_bytes(16)), $house, $from, $quote['end'], (int)($g['adults'] ?? 2), (int)($g['children'] ?? 0), $name, $email, clean_line((string)($g['phone'] ?? ''), 40), mb_substr(trim((string)($g['message'] ?? '')), 0, 2000),
                $lang, $status, $source, json_encode($quote['lines']), $quote['total'], $quote['down'], $quote['borg'], $status === 'requested' ? time() + 3600 * (int)setting('hold_hours') : null, time()]);
        $id = (int)db()->lastInsertId();
        db()->exec('COMMIT');
    } catch (Throwable $x) { db()->exec('ROLLBACK'); throw $x; }
    return ['booking' => row('SELECT * FROM bookings WHERE id=?', [$id])];
}
/** Wat moet er nog ingevuld zijn voordat er geld gevraagd mag worden? */
function payment_missing(): array {
    $m = [];
    if (setting('iban') === '') $m[] = 'iban';
    if (setting('cancel_published') !== '1') $m[] = 'cancel';
    return $m;
}
/** @return string|null foutcode, of null als het gelukt is */
function set_status(int $id, string $to, bool $mail = true): ?string {
    $from = ['accepted' => ['requested', 'expired'], 'paid' => ['accepted'], 'declined' => ['requested', 'expired'], 'cancelled' => ['accepted', 'paid']];
    expire_requests();
    if ($to === 'accepted' && payment_missing()) return 'setup';
    db()->exec('BEGIN IMMEDIATE');
    try {
        $b = row('SELECT * FROM bookings WHERE id=?', [$id]);
        if (!$b || !in_array($b['status'], $from[$to] ?? [], true)) { db()->exec('ROLLBACK'); return 'state'; }
        if ($to === 'accepted' && !is_free($b['house'], $b['start'], $b['end'], $id)) { db()->exec('ROLLBACK'); return 'taken'; }
        q('UPDATE bookings SET status=?, expires=NULL WHERE id=?', [$to, $id]);
        db()->exec('COMMIT');
    } catch (Throwable $x) { db()->exec('ROLLBACK'); throw $x; }
    if ($mail) mail_status(['status' => $to] + $b);
    return null;
}
/** Kiesbare weken met prijs en vrije huizen. */
function weeks(): array {
    $ps = rows('SELECT start,cents FROM prices WHERE start>? ORDER BY start', [today()]);
    if (!$ps) return [];
    $busy = []; foreach (HOUSES as $h => $_) $busy[$h] = busy((string)$h, today(), add_days(end($ps)['start'], 7));
    foreach ($ps as &$p) {
        $p['end'] = add_days($p['start'], 7);
        foreach ($busy as $h => $list) { $p['free'][$h] = true; foreach ($list as $x) if ($x['start'] < $p['end'] && $x['end'] > $p['start']) { $p['free'][$h] = false; break; } }
    }
    return $ps;
}
