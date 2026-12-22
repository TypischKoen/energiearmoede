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

const PAY_METHODS = ['ideal' => 'iDEAL | Wero', 'wero' => 'Wero voor andere landen', 'customer_balance' => 'Overmaken via Stripe']; // bewust geen creditcard

/** @throws RuntimeException met een leesbare melding */
function stripe(string $method, string $path, array $p = [], string $idem = '', ?string $key = null): array {
    $c = curl_init((getenv('VEZELAY_STRIPE') ?: 'https://api.stripe.com') . "/v1/$path" . ($method === 'GET' && $p ? '?' . http_build_query($p) : ''));
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_HTTPHEADER => array_merge(['Authorization: Bearer ' . ($key ?? setting('stripe_key')), 'Stripe-Version: 2026-09-30.endive'], $idem !== '' ? ["Idempotency-Key: $idem"] : [])]);
    if ($method === 'POST') curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($p));
    $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE);
    if ($r === false) throw new RuntimeException('Stripe is niet bereikbaar: ' . curl_error($c));
    $j = json_decode((string)$r, true);
    if ($code >= 400 || !is_array($j)) throw new RuntimeException('Stripe: ' . ($j['error']['message'] ?? "fout $code"));
    return $j;
}
/** Welke van onze betaalwijzen staan bij Stripe aan? */
function stripe_methods(): array { return array_values(array_intersect(array_keys(PAY_METHODS), explode(',', setting('stripe_methods')))); }
function refresh_methods(?string $key = null): void {
    $on = [];
    foreach (stripe('GET', 'payment_method_configurations', ['limit' => 100], '', $key)['data'] as $c)
        if ($c['is_default'] && $c['active'] && !$c['application']) $on = array_filter(array_keys(PAY_METHODS), fn($m) => !empty($c[$m]['available']));
    set_setting('stripe_methods', implode(',', $on)); set_setting('stripe_day', today());
}
/** Slaat een nieuwe sleutel op. Van proef naar echt bestaan de oude betaalpagina's niet meer, dus die gaan dicht. */
function connect_stripe(string $k): void {
    refresh_methods($k); $old = setting('stripe_key'); set_setting('stripe_key', $k); set_setting('stripe_hook', '');
    if ($old !== '' && str_contains($old, '_test_') !== str_contains($k, '_test_')) q("UPDATE payments SET status='expired' WHERE status='open' AND method='stripe'");
}
function stripe_on(): bool { return setting('stripe_key') !== '' && stripe_methods(); }
/** De gast koos voor overmaken via Stripe en dat geld is nog onderweg. */
function transfer_pending(int $id): bool { return (bool)val("SELECT 1 FROM payments WHERE booking_id=? AND status='open' AND intent='transfer'", [$id]); }
/** Gegevens van een lopende overboeking bij deze betaalpagina, of null. */
function transfer_info(array $s): ?array {
    if ($s['status'] !== 'complete' || $s['payment_status'] === 'paid' || empty($s['payment_intent'])) return null;
    $i = stripe('GET', "payment_intents/{$s['payment_intent']}"); $x = $i['next_action']['display_bank_transfer_instructions'] ?? null;
    return ['status' => $i['status'], 'transfer' => $x !== null, 'url' => $x['hosted_instructions_url'] ?? null, 'part' => $x && isset($x['amount_remaining']) && $x['amount_remaining'] < $i['amount']];
}

/** Maakt een betaalpagina bij Stripe en geeft het adres. Een open betaling wordt hergebruikt, zodat niemand dubbel betaalt. */
function start_checkout(array $b): ?string {
    check_payments((int)$b['id']);
    $b = row('SELECT * FROM bookings WHERE id=?', [$b['id']]); $n = next_payment($b);
    if (!$n || !stripe_on()) return null;
    foreach (rows("SELECT * FROM payments WHERE booking_id=? AND status='open'", [$b['id']]) as $p) {
        $s = stripe('GET', "checkout/sessions/{$p['ref']}");
        if ((int)$p['cents'] === $n['cents']) return $s['status'] === 'open' ? $s['url'] : (transfer_info($s)['url'] ?? null); // geen adres: de bank verwerkt het nog
        if (!drop_payment($s)) return null;
    }
    // Eén klant bij Stripe per boeking: die houdt dan steeds hetzelfde rekeningnummer om naar over te maken
    $old = val("SELECT ref FROM payments WHERE booking_id=? AND method='stripe' AND kind<>'refund' ORDER BY id DESC LIMIT 1", [$b['id']]); $who = null;
    if ($old) try { $who = stripe('GET', "checkout/sessions/$old")['customer']; } catch (RuntimeException) {} // van een andere sleutel
    $l = $b['lang']; $u = abs_url("$l/b/{$b['token']}"); $who ??= stripe('POST', 'customers', ['email' => $b['email'], 'preferred_locales' => [$l], 'description' => 'Boeking ' . booking_ref($b)], 'klant-' . md5($b['token']))['id'];
    $make = fn() => ['mode' => 'payment', 'locale' => $l, 'customer' => $who, 'client_reference_id' => booking_ref($b), 'allowed_payment_method_types' => stripe_methods(), 'adaptive_pricing' => ['enabled' => 'false'],
        'line_items' => [['quantity' => 1, 'price_data' => ['currency' => 'eur', 'unit_amount' => $n['cents'], 'product_data' => ['name' => house_name($b['house'], $l) . ', ' . fmt_date($b['start'], true, $l) . ' - ' . fmt_date($b['end'], true, $l)]]]],
        'payment_intent_data' => ['description' => 'Boeking ' . booking_ref($b)], 'success_url' => "$u?betaald=1", 'cancel_url' => "$u?betaald=0"]
        + (in_array('customer_balance', stripe_methods(), true) ? ['payment_method_options' => ['customer_balance' => ['funding_type' => 'bank_transfer', 'bank_transfer' => ['type' => 'eu_bank_transfer', 'eu_bank_transfer' => ['country' => 'NL']]]]] : []);
    // Twee keer klikken geeft bij Stripe dezelfde betaalpagina, want de sleutel is dan gelijk
    $nr = val('SELECT COUNT(*) FROM payments WHERE booking_id=?', [$b['id']]); $new = function () use ($make, $b, $nr) { $x = $make(); return stripe('POST', 'checkout/sessions', $x, 'betaling-' . md5($b['token'] . $nr . json_encode($x))); };
    try { $s = $new(); } catch (RuntimeException $x) { // staat er intussen een betaalwijze uit?
        $was = stripe_methods(); refresh_methods(); if (!stripe_methods() || $was === stripe_methods()) throw $x; $s = $new();
    }
    q("INSERT OR IGNORE INTO payments(booking_id,kind,method,cents,status,ref,created) VALUES(?,?,'stripe',?,'open',?,?)", [$b['id'], $n['kind'], $n['cents'], $s['id'], time()]);
    return $s['url'];
}
/** Trekt een open betaling in als dat kan. Is er al (een deel) betaald, dan blijven we hem volgen. */
function drop_payment(array $s): bool {
    if ($s['status'] === 'open') stripe('POST', "checkout/sessions/{$s['id']}/expire");
    elseif ($s['status'] === 'complete') { $t = transfer_info($s); if (!$t || !$t['transfer'] || $t['part']) return false; stripe('POST', "payment_intents/{$s['payment_intent']}/cancel"); }
    q("UPDATE payments SET status='expired' WHERE ref=? AND status='open'", [$s['id']]); return true;
}
function drop_open(int $id): void { foreach (rows("SELECT ref FROM payments WHERE booking_id=? AND status='open'", [$id]) as $p) drop_payment(stripe('GET', "checkout/sessions/{$p['ref']}")); }
/** Vraagt Stripe zelf of openstaande betalingen gelukt zijn. Een melding van buiten wordt dus nooit op haar woord geloofd. */
function check_payments(?int $booking = null, ?string $ref = null): void {
    if (setting('stripe_key') === '') return;
    foreach (rows("SELECT * FROM payments WHERE status='open' AND method='stripe'" . ($booking ? ' AND booking_id=' . $booking : '') . ($ref !== null ? ' AND ref=?' : ''), $ref !== null ? [$ref] : []) as $p) {
        $s = stripe('GET', "checkout/sessions/{$p['ref']}");
        if ($s['payment_status'] === 'paid') {
            if ((int)$s['amount_total'] !== (int)$p['cents'] || $s['currency'] !== 'eur') { error_log("Stripe {$p['ref']}: ander bedrag"); continue; }
            if (q("UPDATE payments SET status='paid',intent=?,paid=? WHERE id=? AND status='open'", [(string)$s['payment_intent'], time(), $p['id']])->rowCount()) after_payment((int)$p['booking_id'], (int)$p['cents'], 'Stripe');
            continue;
        }
        $t = transfer_info($s);
        if ($s['status'] === 'expired' || ($t && $t['status'] === 'canceled')) q("UPDATE payments SET status='expired' WHERE id=? AND status='open'", [$p['id']]);
        elseif ($t && $t['transfer']) q("UPDATE payments SET intent='transfer' WHERE id=? AND status='open'", [$p['id']]);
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
/** Deel dat via Stripe terug kan: [[intent, centen], ...] of null als het niet genoeg is. */
function stripe_refundable(int $id, int $cents): ?array {
    $out = [];
    foreach (rows("SELECT intent,cents FROM payments WHERE booking_id=? AND method='stripe' AND status='paid' AND kind<>'refund' AND intent<>'' ORDER BY id DESC", [$id]) as $p) {
        $free = (int)$p['cents'] - (int)val("SELECT COALESCE(SUM(cents),0) FROM payments WHERE kind='refund' AND intent=?", [$p['intent']]);
        if ($free > 0 && $cents > 0) { $out[] = [$p['intent'], $x = min($free, $cents)]; $cents -= $x; }
    }
    return $cents > 0 ? null : $out;
}
/** Betaalt terug. $nonce komt uit het formulier: twee keer klikken betaalt dus maar één keer terug. */
function refund(array $b, int $cents, string $nonce, bool $viaStripe, string $reason): ?string {
    $id = (int)$b['id'];
    if (val('SELECT 1 FROM payments WHERE ref LIKE ?', ["refund-$nonce-%"])) return null;
    if ($cents <= 0 || $cents > received($id)) return 'Dit bedrag is hoger dan wat er ontvangen is.';
    $parts = $viaStripe ? stripe_refundable($id, $cents) : [['', $cents]];
    if ($parts === null) return 'Zoveel kan niet via Stripe terug. Maak het zelf over.';
    $mail = false;
    foreach ($parts as $i => [$intent, $c]) {
        if ($viaStripe) try {
            $bank = stripe('GET', "payment_intents/$intent", ['expand' => ['payment_method']])['payment_method']['type'] === 'customer_balance'; $mail = $mail || $bank;
            stripe('POST', 'refunds', ['payment_intent' => $intent, 'amount' => $c] + ($bank ? ['instructions_email' => $b['email']] : []), "refund-$nonce-$i"); // weet Stripe het rekeningnummer niet, dan vraagt Stripe dat aan de gast
        } catch (RuntimeException $x) { return $x->getMessage(); }
        q("INSERT OR IGNORE INTO payments(booking_id,kind,method,cents,status,ref,intent,created,paid) VALUES(?,'refund',?,?,'paid',?,?,?,?)", [$id, $viaStripe ? 'stripe' : 'bank', $c, "refund-$nonce-$i", $intent, time(), time()]);
    }
    q('UPDATE bookings SET settled=1 WHERE id=?', [$id]);
    mail_guest($b, 'refund', ['amount' => money($cents, $b['lang']), 'reason' => trim($reason . ($mail ? "\n\n" . t('refund.stripe', [], $b['lang']) : ''))]);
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
                $s = stripe('GET', "checkout/sessions/{$p['ref']}");
                if ($s['status'] === 'complete' && (int)$b['expires'] + 3 * 86400 > time()) continue 2; // een overboeking is soms een paar dagen onderweg
                if (!drop_payment($s)) continue 2; // er is al een deel binnen of de bank is nog bezig
            }
        } catch (RuntimeException $x) { error_log((string)$x); continue; } // Stripe onbereikbaar: volgende keer opnieuw
        if (!q("UPDATE bookings SET status='cancelled',expires=NULL WHERE id=? AND status='accepted' AND expires<? AND NOT EXISTS(SELECT 1 FROM payments WHERE booking_id=bookings.id AND status='paid')", [$id, time()])->rowCount()) continue;
        mail_guest($b, 'unpaid'); mail_owner("Vervallen: {$b['name']}", "{$b['name']} heeft niet op tijd betaald voor huis {$b['house']} ({$b['start']} tot {$b['end']}). De boeking is geannuleerd en de dagen zijn weer vrij. De gast heeft een mail gekregen." . $url($b));
    }
}
/** Klusjes op de achtergrond: agenda's ophalen, betalingen nakijken, herinneringen sturen. */
function tick(): void {
    sync_all(840); expire_requests();
    try { check_payments(); if (setting('stripe_key') !== '') { if (setting('stripe_day') !== today()) refresh_methods(); if (setting('live') === '1') ensure_hook(); } } catch (RuntimeException $x) { error_log((string)$x); }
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
/** Laat Stripe een seintje sturen bij elke betaling. Eenmalig per sleutel en adres. */
function ensure_hook(): void {
    $url = abs_url('stripe'); $mark = hash('sha256', $url . setting('stripe_key'));
    if (setting('stripe_hook') === $mark) return;
    stripe('POST', 'webhook_endpoints', ['url' => $url, 'enabled_events' => ['checkout.session.completed', 'checkout.session.async_payment_succeeded', 'checkout.session.async_payment_failed']]);
    set_setting('stripe_hook', $mark);
}
