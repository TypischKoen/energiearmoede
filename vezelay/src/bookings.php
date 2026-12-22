<?php
declare(strict_types=1);

const ST = ['requested' => 'Nieuwe aanvraag', 'accepted' => 'Contract verstuurd, wacht op betaling', 'paid' => 'Vast', 'declined' => 'Afgewezen', 'expired' => 'Verlopen', 'cancelled' => 'Geannuleerd'];
const HOLDING = "('requested','accepted','paid')";

function expire_requests(): void {
    q("UPDATE bookings SET status='expired' WHERE status='requested' AND expires < ?", [time()]);
}
/** Tot wanneer de gast kan betalen: het einde van de laatste dag, en altijd voor de aankomst. */
function pay_until(array $b): int { return strtotime(max(today(), min(add_days(today(), (int)setting('pay_days')), add_days($b['start'], -1))) . ' 23:59:59'); }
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
    $quote = quote($house, $from, $weeks, $g);
    return isset($quote['error']) && !guest_error($g) ? $quote : insert_booking($house, $from, $quote, $g, $status, $source);
}
function guest_error(array $g): ?string { return clean_line((string)($g['name'] ?? '')) === '' ? 'name' : (filter_var(clean_line((string)($g['email'] ?? '')), FILTER_VALIDATE_EMAIL) ? null : 'email'); }
/** Boeking die Koert zelf invoert: elke dag van de week mag en hij bepaalt de huur. */
function create_custom(string $house, string $from, string $to, int $rent, array $g): array {
    $a = (int)($g['adults'] ?? 0); $c = (int)($g['children'] ?? 0); $n = valid_date($from) && valid_date($to) ? nights($from, $to) : 0;
    if (!isset(HOUSES[$house])) return ['error' => 'house'];
    if ($n < 1 || $n > 60 || $from < today()) return ['error' => 'dates'];
    if ($a < 1 || $c < 0 || $a + $c > (int)setting('max_people')) return ['error' => 'people'];
    if ($rent <= 0) return ['error' => 'rent'];
    $lines = [$n % 7 ? ['k' => 'rent_nights', 'n' => $n, 'cents' => $rent] : ['k' => 'rent', 'n' => intdiv($n, 7), 'cents' => $rent], ['k' => 'cleaning', 'n' => 1, 'cents' => (int)setting('cleaning')], ['k' => 'tax', 'n' => $a * $n, 'cents' => $a * $n * (int)setting('tax')]];
    $borg = (int)setting('borg') + (is_heating_week($from) ? (int)ceil($n / 7) * (int)setting('borg_heating') : 0); $total = array_sum(array_column($lines, 'cents'));
    return insert_booking($house, $from, ['lines' => $lines, 'total' => $total, 'borg' => $borg, 'down' => down_payment($total + $borg), 'end' => $to], $g, 'requested', 'beheer');
}
function insert_booking(string $house, string $from, array $quote, array $g, string $status, string $source): array {
    if ($e = guest_error($g)) return ['error' => $e];
    $lang = isset(LANGS[$g['lang'] ?? '']) ? $g['lang'] : 'nl';
    db()->exec('BEGIN IMMEDIATE');
    try {
        if (!is_free($house, $from, $quote['end'])) { db()->exec('ROLLBACK'); return ['error' => 'taken']; }
        q('INSERT INTO bookings(token,house,start,end,adults,children,name,email,phone,message,lang,status,source,quote,total,down,borg,expires,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [bin2hex(random_bytes(16)), $house, $from, $quote['end'], (int)($g['adults'] ?? 2), (int)($g['children'] ?? 0), clean_line((string)$g['name']), clean_line((string)$g['email']), clean_line((string)($g['phone'] ?? ''), 40), mb_substr(trim((string)($g['message'] ?? '')), 0, 2000),
                $lang, $status, $source, json_encode($quote['lines']), $quote['total'], $quote['down'], $quote['borg'], $status === 'requested' && $source !== 'beheer' ? time() + 3600 * (int)setting('hold_hours') : null, time()]);
        $id = (int)db()->lastInsertId();
        db()->exec('COMMIT');
    } catch (Throwable $x) { db()->exec('ROLLBACK'); throw $x; }
    return ['booking' => row('SELECT * FROM bookings WHERE id=?', [$id])];
}
/** Wat moet er nog ingevuld zijn voordat er geld gevraagd mag worden? */
function payment_missing(): array {
    $m = [];
    if (setting('iban') === '') $m[] = 'iban';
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
        q('UPDATE bookings SET status=?, expires=?, reminded=0 WHERE id=?', [$to, $to === 'accepted' ? pay_until($b) : null, $id]);
        if ($to === 'accepted') q('UPDATE bookings SET contract=? WHERE id=?', [make_contract($b), $id]);
        db()->exec('COMMIT');
    } catch (Throwable $x) { db()->exec('ROLLBACK'); throw $x; }
    if ($mail) mail_guest(row('SELECT * FROM bookings WHERE id=?', [$id]), $to);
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
