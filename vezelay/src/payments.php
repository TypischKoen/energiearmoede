<?php
declare(strict_types=1);
// Betalingen. Alles in centen. Bij een boeking betaalt de gast huur en bijkomende kosten (total) plus de borg.

const OWN = ['website', 'beheer']; // boekingen waarvan wij zelf het geld innen; andere lopen via een platform

/** 25% van het hele bedrag, op tientjes afgerond, zoals in het contract. */
function down_payment(int $grand): int { return min($grand, (int)round($grand * (int)setting('down_pct') / 100 / 1000) * 1000); }
function grand(array $b): int { return (int)$b['total'] + (int)$b['borg']; }
function rest_date(array $b): string { return add_days($b['start'], -7 * (int)setting('rest_weeks')); }
/** Netto ontvangen: betalingen min terugbetalingen. */
function received(int $id): int { return (int)val("SELECT COALESCE(SUM(CASE kind WHEN 'refund' THEN -cents ELSE cents END),0) FROM payments WHERE booking_id=? AND status='paid'", [$id]); }
function fully_paid(array $b): bool { return $b['status'] === 'paid' && ($b['settled'] || !in_array($b['source'], OWN, true) || received((int)$b['id']) >= grand($b)); }
/** Wat moet de gast nu betalen? @return array{kind:string,cents:int,by:string}|null */
function next_payment(array $b): ?array {
    if ($b['settled'] || !in_array($b['status'], ['accepted', 'paid'], true) || !in_array($b['source'], OWN, true)) return null;
    $got = received((int)$b['id']); $left = grand($b) - $got; if ($left <= 0) return null;
    if ($b['status'] === 'accepted' && rest_date($b) > today() && $got < (int)$b['down']) return ['kind' => 'down', 'cents' => (int)$b['down'] - $got, 'by' => ''];
    return ['kind' => 'rest', 'cents' => $left, 'by' => max(rest_date($b), today())];
}

/** Koert heeft het geld op zijn bank gezien. $nonce komt uit het formulier, zodat twee keer klikken niet dubbel telt. */
function bank_payment(int $booking, int $cents, string $nonce): bool {
    if ($cents <= 0 || !q("INSERT OR IGNORE INTO payments(booking_id,kind,method,cents,status,ref,created,paid) VALUES(?,'rest','bank',?,'paid',?,?,?)", [$booking, $cents, "bank-$nonce", time(), time()])->rowCount()) return false;
    after_payment($booking, $cents); return true;
}
/** Verwerkt binnengekomen geld: status, mail aan de gast en bericht aan Koert. */
function after_payment(int $id, int $cents): void {
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]); $was = $b['status']; $extra = '';
    if ($was === 'accepted' && received($id) >= (int)$b['down']) $was = set_status($id, 'paid', false) ?? 'nu vast';
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]);
    if (fully_paid($b)) mail_guest($b, 'complete');
    elseif ($was === 'nu vast') mail_guest($b, 'paid', ['got' => money(received($id), $b['lang'])]);
    if (!in_array($b['status'], ['accepted', 'paid'], true)) $extra = "\n\nLet op: deze boeking staat op \"" . ST[$b['status']] . '". Betaal het geld terug of neem contact op met de gast.';
    mail_owner("Betaald: {$b['name']}, " . money($cents, 'nl'), "{$b['name']} heeft " . money($cents, 'nl') . " betaald voor huis {$b['house']} ({$b['start']} tot {$b['end']}).\nNog open: " . money(max(0, grand($b) - received($id)), 'nl') . ".$extra\n\n" . abs_url("beheer/boeking/$id"));
}

/** Hoeveel krijgt de gast terug volgens de annuleringsregels in het contract? */
function cancel_refund(array $b, ?string $day = null): int {
    $day ??= today(); $got = received((int)$b['id']); $clean = 0;
    foreach (json_decode($b['quote'], true) as $l) if ($l['k'] === 'cleaning') $clean = (int)$l['cents'];
    $months = (new DateTimeImmutable($b['start']))->modify('-4 months')->format('Y-m-d');
    $cost = match (true) { $day <= $months => 10000, $day <= add_days($b['start'], -42) => (int)$b['down'], $day <= add_days($b['start'], -3) => (int)$b['total'] - $clean, default => (int)$b['total'] };
    return max(0, $got - $cost);
}
/** Noteert wat Koert zelf heeft teruggestort en mailt de gast. */
function refund(array $b, int $cents, string $nonce, string $reason): ?string {
    $id = (int)$b['id'];
    if (val('SELECT 1 FROM payments WHERE ref=?', ["refund-$nonce"])) return null;
    if ($cents <= 0 || $cents > received($id)) return 'Dit bedrag is hoger dan wat er ontvangen is.';
    if (!q("INSERT OR IGNORE INTO payments(booking_id,kind,method,cents,status,ref,created,paid) VALUES(?,'refund','bank',?,'paid',?,?,?)", [$id, $cents, "refund-$nonce", time(), time()])->rowCount()) return null;
    q('UPDATE bookings SET settled=1 WHERE id=?', [$id]);
    mail_guest($b, 'refund', ['amount' => money($cents, $b['lang']), 'reason' => $reason]);
    return null;
}

/** Niets betaald voor de uiterste dag: de boeking vervalt. Koert krijgt een dag eerder bericht, want een overboeking ziet de site niet. */
function cancel_unpaid(): void {
    $url = fn(array $b) => "\n\n" . abs_url("beheer/boeking/{$b['id']}");
    foreach (rows("SELECT * FROM bookings WHERE status='accepted' AND expires IS NOT NULL AND expires<?", [time() + 86400]) as $b) {
        $id = (int)$b['id']; if (received($id) > 0) continue;
        if ((int)$b['expires'] >= time()) {
            if (q('UPDATE bookings SET reminded=1 WHERE id=? AND reminded=0', [$id])->rowCount()) mail_owner("Kijk op je bank: {$b['name']}", "{$b['name']} heeft nog niet betaald voor huis {$b['house']} vanaf {$b['start']}. Na " . fmt_date(date('Y-m-d', (int)$b['expires']), true, 'nl') . " annuleert de site de boeking vanzelf.\n\nStaat het geld al op je bankrekening? Klik dan bij de boeking op \"Geld is binnen\"." . $url($b));
            continue;
        }
        if (!q("UPDATE bookings SET status='cancelled',expires=NULL WHERE id=? AND status='accepted' AND expires<? AND NOT EXISTS(SELECT 1 FROM payments WHERE booking_id=bookings.id AND status='paid')", [$id, time()])->rowCount()) continue;
        mail_guest($b, 'unpaid'); mail_owner("Vervallen: {$b['name']}", "{$b['name']} heeft niet op tijd betaald voor huis {$b['house']} ({$b['start']} tot {$b['end']}). De boeking is geannuleerd en de dagen zijn weer vrij. De gast heeft een mail gekregen." . $url($b));
    }
}
/** Klusjes op de achtergrond: agenda's ophalen, herinneringen sturen. */
function tick(): void {
    sync_all(840); expire_requests();
    cancel_unpaid();
    foreach (rows("SELECT * FROM bookings WHERE status='paid' AND reminded<2 AND end>?", [today()]) as $b) {
        $n = next_payment($b); if (!$n) continue; $rest = rest_date($b);
        if ((int)$b['reminded'] === 0 && today() >= add_days($rest, -7) && today() <= $rest && q('UPDATE bookings SET reminded=1 WHERE id=? AND reminded=0', [$b['id']])->rowCount()) mail_guest($b, 'rest');
        elseif (today() >= add_days($rest, 3) && q('UPDATE bookings SET reminded=2 WHERE id=? AND reminded<2', [$b['id']])->rowCount()) {
            mail_guest($b, 'late'); mail_owner("Nog niet betaald: {$b['name']}", "{$b['name']} moet nog " . money($n['cents'], 'nl') . " betalen voor huis {$b['house']} vanaf {$b['start']}. De gast heeft net een herinnering gekregen. Bel eventueel: {$b['phone']}\n\n" . abs_url("beheer/boeking/{$b['id']}"));
        }
    }
}
/** Draait tick() hoogstens elk kwartier, nadat de bezoeker zijn pagina al heeft. Een cronjob is daardoor niet nodig. */
function maybe_tick(): void {
    $done = function_exists('litespeed_finish_request') ? 'litespeed_finish_request' : (function_exists('fastcgi_finish_request') ? 'fastcgi_finish_request' : null);
    if (!$done || !q("UPDATE settings SET v=? WHERE k='last_tick' AND CAST(v AS INTEGER)<?", [(string)time(), time() - 900])->rowCount()) return;
    if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
    $done(); ignore_user_abort(true); set_time_limit(120);
    try { tick(); } catch (Throwable $x) { error_log((string)$x); }
}
