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

const PAY_METHODS = ['ideal' => 'iDEAL | Wero', 'wero' => 'Wero voor andere landen', 'banktransfer' => 'Overmaken via Mollie']; // bewust geen creditcard

/** @throws RuntimeException met een leesbare melding */
function mollie(string $method, string $path, array $p = [], string $idem = '', ?string $key = null): array {
    $c = curl_init((getenv('VEZELAY_MOLLIE') ?: 'https://api.mollie.com') . "/v2/$path");
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge(['Authorization: Bearer ' . ($key ?? setting('mollie_key')), 'Content-Type: application/json'], $idem !== '' ? ["Idempotency-Key: $idem"] : [])]);
    if ($p) curl_setopt($c, CURLOPT_POSTFIELDS, json_encode($p));
    $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    if ($r === false) throw new RuntimeException('Mollie is niet bereikbaar: ' . curl_error($c));
    $j = json_decode((string)$r, true);
    if ($code >= 400 || (!is_array($j) && $code !== 204)) throw new RuntimeException('Mollie: ' . ($j['detail'] ?? "fout $code"));
    return $j ?? [];
}
function mollie_amount(int $cents): array { return ['currency' => 'EUR', 'value' => number_format($cents / 100, 2, '.', '')]; }
/** Welke van onze betaalwijzen staan bij Mollie aan? */
function mollie_methods(): array { return array_values(array_intersect(array_keys(PAY_METHODS), explode(',', setting('mollie_methods')))); }
function refresh_methods(?string $key = null): void {
    $on = array_column(mollie('GET', 'methods', [], '', $key)['_embedded']['methods'] ?? [], 'id');
    set_setting('mollie_methods', implode(',', array_intersect(array_keys(PAY_METHODS), $on))); set_setting('mollie_day', today());
}
function mollie_on(): bool { return setting('mollie_key') !== '' && mollie_methods(); }
/** De gast koos voor overmaken via Mollie en dat geld is nog onderweg. */
function transfer_pending(int $id): bool { return (bool)val("SELECT 1 FROM payments WHERE booking_id=? AND status='open' AND intent='banktransfer'", [$id]); }

/** Maakt een betaalpagina bij Mollie en geeft het adres. Een open betaling wordt hergebruikt, zodat niemand dubbel betaalt. */
function start_checkout(array $b): ?string {
    check_payments((int)$b['id']);
    $b = row('SELECT * FROM bookings WHERE id=?', [$b['id']]); $n = next_payment($b);
    if (!$n || !mollie_on()) return null;
    foreach (rows("SELECT * FROM payments WHERE booking_id=? AND status='open'", [$b['id']]) as $p) {
        $m = mollie('GET', "payments/{$p['ref']}");
        if ((int)$p['cents'] === $n['cents']) return $m['_links']['checkout']['href'] ?? $m['_links']['status']['href'] ?? null; // geen adres: de bank verwerkt het nog
        drop_payment($p['ref'], $m);
    }
    $l = $b['lang']; $u = abs_url("$l/b/{$b['token']}");
    $new = fn() => mollie('POST', 'payments', ['amount' => mollie_amount($n['cents']), 'description' => booking_ref($b) . ' ' . house_name($b['house'], $l), 'method' => mollie_methods(),
        'locale' => ['nl' => 'nl_NL', 'en' => 'en_GB', 'de' => 'de_DE', 'fr' => 'fr_FR'][$l], 'redirectUrl' => "$u?betaald=1", 'cancelUrl' => "$u?betaald=0"] + (setting('live') === '1' ? ['webhookUrl' => abs_url('mollie')] : []));
    try { $m = $new(); } catch (RuntimeException $x) { // staat er intussen een betaalwijze uit?
        $was = mollie_methods(); refresh_methods(); if (!mollie_methods() || $was === mollie_methods()) throw $x; $m = $new();
    }
    q("INSERT INTO payments(booking_id,kind,method,cents,status,ref,created) VALUES(?,?,'mollie',?,'open',?,?)", [$b['id'], $n['kind'], $n['cents'], $m['id'], time()]);
    return $m['_links']['checkout']['href'];
}
/** Trekt een open betaling in als dat kan. Anders blijven we hem volgen: hij kan nog binnenkomen. */
function drop_payment(string $ref, array $m): bool {
    if (empty($m['isCancelable'])) return false;
    mollie('DELETE', "payments/$ref"); q("UPDATE payments SET status='expired' WHERE ref=? AND status='open'", [$ref]); return true;
}
function drop_transfers(int $id): void { foreach (rows("SELECT ref FROM payments WHERE booking_id=? AND status='open'", [$id]) as $p) drop_payment($p['ref'], mollie('GET', "payments/{$p['ref']}")); }
/** Vraagt Mollie zelf of openstaande betalingen gelukt zijn. Een melding van buiten wordt dus nooit op haar woord geloofd. */
function check_payments(?int $booking = null, ?string $ref = null): void {
    if (setting('mollie_key') === '') return;
    foreach (rows("SELECT * FROM payments WHERE status='open' AND method='mollie'" . ($booking ? ' AND booking_id=' . $booking : '') . ($ref !== null ? ' AND ref=?' : ''), $ref !== null ? [$ref] : []) as $p) {
        $m = mollie('GET', "payments/{$p['ref']}");
        if ($m['status'] === 'paid') {
            if ($m['amount'] != mollie_amount((int)$p['cents'])) { error_log("Mollie {$p['ref']}: ander bedrag"); continue; }
            if (q("UPDATE payments SET status='paid',intent=?,paid=? WHERE id=? AND status='open'", [$p['ref'], time(), $p['id']])->rowCount()) after_payment((int)$p['booking_id'], (int)$p['cents'], 'Mollie');
        } elseif (in_array($m['status'], ['expired', 'canceled', 'failed'], true)) q("UPDATE payments SET status='expired' WHERE id=? AND status='open'", [$p['id']]);
        elseif (($m['method'] ?? '') === 'banktransfer') q("UPDATE payments SET intent='banktransfer' WHERE id=? AND status='open'", [$p['id']]);
    }
}
function bank_payment(int $booking, int $cents, string $nonce): bool {
    if ($cents <= 0 || !q("INSERT OR IGNORE INTO payments(booking_id,kind,method,cents,status,ref,created,paid) VALUES(?,'rest','bank',?,'paid',?,?,?)", [$booking, $cents, "bank-$nonce", time(), time()])->rowCount()) return false;
    after_payment($booking, $cents, 'de bank'); return true;
}
/** Verwerkt binnengekomen geld: status, mail aan de gast en bericht aan Koert. */
function after_payment(int $id, int $cents, string $via): void {
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]); $was = $b['status']; $extra = '';
    if ($was === 'accepted' && received($id) >= (int)$b['down']) $was = set_status($id, 'paid', false) ?? 'nu vast';
    $b = row('SELECT * FROM bookings WHERE id=?', [$id]);
    if (fully_paid($b)) mail_guest($b, 'complete');
    elseif ($was === 'nu vast') mail_guest($b, 'paid', ['got' => money(received($id), $b['lang'])]);
    if (!in_array($b['status'], ['accepted', 'paid'], true)) $extra = "\n\nLet op: deze boeking staat op \"" . ST[$b['status']] . '". Betaal het geld terug of neem contact op met de gast.';
    mail_owner("Betaald: {$b['name']}, " . money($cents, 'nl'), "{$b['name']} heeft " . money($cents, 'nl') . " betaald via $via voor huis {$b['house']} ({$b['start']} tot {$b['end']}).\nNog open: " . money(max(0, grand($b) - received($id)), 'nl') . ".$extra\n\n" . abs_url("beheer/boeking/$id"));
}

/** Hoeveel krijgt de gast terug volgens de annuleringsregels in het contract? */
function cancel_refund(array $b, ?string $day = null): int {
    $day ??= today(); $got = received((int)$b['id']); $clean = 0;
    foreach (json_decode($b['quote'], true) as $l) if ($l['k'] === 'cleaning') $clean = (int)$l['cents'];
    $months = (new DateTimeImmutable($b['start']))->modify('-4 months')->format('Y-m-d');
    $cost = match (true) { $day <= $months => 10000, $day <= add_days($b['start'], -42) => (int)$b['down'], $day <= add_days($b['start'], -3) => (int)$b['total'] - $clean, default => (int)$b['total'] };
    return max(0, $got - $cost);
}
/** Deel dat via Mollie terug kan: [[intent, centen], ...] of null als het niet genoeg is. */
function mollie_refundable(int $id, int $cents): ?array {
    $out = [];
    foreach (rows("SELECT intent,cents FROM payments WHERE booking_id=? AND method='mollie' AND status='paid' AND kind<>'refund' AND intent<>'' ORDER BY id DESC", [$id]) as $p) {
        $free = (int)$p['cents'] - (int)val("SELECT COALESCE(SUM(cents),0) FROM payments WHERE kind='refund' AND intent=?", [$p['intent']]);
        if ($free > 0 && $cents > 0) { $out[] = [$p['intent'], $x = min($free, $cents)]; $cents -= $x; }
    }
    return $cents > 0 ? null : $out;
}
/** Betaalt terug. $nonce komt uit het formulier: twee keer klikken betaalt dus maar één keer terug. */
function refund(array $b, int $cents, string $nonce, bool $viaMollie, string $reason): ?string {
    $id = (int)$b['id'];
    if (val('SELECT 1 FROM payments WHERE ref LIKE ?', ["refund-$nonce-%"])) return null;
    if ($cents <= 0 || $cents > received($id)) return 'Dit bedrag is hoger dan wat er ontvangen is.';
    $parts = $viaMollie ? mollie_refundable($id, $cents) : [['', $cents]];
    if ($parts === null) return 'Zoveel kan niet via Mollie terug. Maak het zelf over.';
    foreach ($parts as $i => [$intent, $c]) {
        if ($viaMollie) try { mollie('POST', "payments/$intent/refunds", ['amount' => mollie_amount($c), 'description' => 'Boeking ' . booking_ref($b)], "refund-$nonce-$i"); } catch (RuntimeException $x) { return $x->getMessage(); }
        q("INSERT OR IGNORE INTO payments(booking_id,kind,method,cents,status,ref,intent,created,paid) VALUES(?,'refund',?,?,'paid',?,?,?,?)", [$id, $viaMollie ? 'mollie' : 'bank', $c, "refund-$nonce-$i", $intent, time(), time()]);
    }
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
        try {
            check_payments($id);
            if (received($id) > 0) continue;
            foreach (rows("SELECT ref FROM payments WHERE booking_id=? AND status='open'", [$id]) as $p) {
                $m = mollie('GET', "payments/{$p['ref']}");
                if (($m['method'] ?? '') === 'banktransfer' && (int)$b['expires'] + 3 * 86400 > time()) continue 2; // een overboeking is soms een paar dagen onderweg
                if (!drop_payment($p['ref'], $m)) continue 2; // de gast is misschien net aan het betalen
            }
        } catch (RuntimeException $x) { error_log((string)$x); continue; } // Mollie onbereikbaar: volgende keer opnieuw
        if (!q("UPDATE bookings SET status='cancelled',expires=NULL WHERE id=? AND status='accepted' AND expires<? AND NOT EXISTS(SELECT 1 FROM payments WHERE booking_id=bookings.id AND status='paid')", [$id, time()])->rowCount()) continue;
        mail_guest($b, 'unpaid'); mail_owner("Vervallen: {$b['name']}", "{$b['name']} heeft niet op tijd betaald voor huis {$b['house']} ({$b['start']} tot {$b['end']}). De boeking is geannuleerd en de dagen zijn weer vrij. De gast heeft een mail gekregen." . $url($b));
    }
}
/** Klusjes op de achtergrond: agenda's ophalen, betalingen nakijken, herinneringen sturen. */
function tick(): void {
    sync_all(840); expire_requests();
    try { check_payments(); if (setting('mollie_key') !== '' && setting('mollie_day') !== today()) refresh_methods(); } catch (RuntimeException $x) { error_log((string)$x); }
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
