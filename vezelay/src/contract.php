<?php
declare(strict_types=1);

/** Kenmerk zoals Koert het altijd deed: 0911 1511 2626 = 9 nov tot 15 nov, huis 26, 2026. */
function booking_ref(array $b): string { $d = fn(string $x) => substr($x, 8, 2) . substr($x, 5, 2); return $d($b['start']) . ' ' . $d($b['end']) . ' ' . $b['house'] . substr($b['start'], 2, 2); }
const DAYS = ['nl' => ['maandag', 'dinsdag', 'woensdag', 'donderdag', 'vrijdag', 'zaterdag', 'zondag'], 'en' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
    'de' => ['Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag', 'Sonntag'], 'fr' => ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche']];
function fmt_day(string $d, string $l): string { return DAYS[$l][(int)date('N', strtotime($d)) - 1] . ' ' . fmt_date($d, true, $l); }

/** Het contract als tekst. Met $mark staan de ingevulde delen tussen \x02 en \x03, zodat het beheer ze rood kan tonen. */
function make_contract(array $b, ?string $l = null, bool $mark = false): string {
    $l ??= $b['lang']; $m = fn(string $s) => $mark && $s !== '' ? "\x02$s\x03" : $s; $eur = fn(int $c) => $m(money($c, $l));
    $v = ['house' => $m(house_name($b['house'], $l)), 'number' => $m($b['house']), 'name' => $m($b['name']), 'date' => $m(fmt_date(today(), true, $l)), 'from' => $m(fmt_day($b['start'], $l)), 'to' => $m(fmt_day($b['end'], $l)),
        'people' => $m(t('contract.people', ['a' => $b['adults']], $l) . ((int)$b['children'] ? ' ' . t('contract.children', ['c' => $b['children']], $l) : '')), 'extra' => $m(trim(preg_replace('/\R\s*\R/', "\n", $b['extra']))),
        'link' => abs_url("$l/b/{$b['token']}"), 'total' => $eur(grand($b)), 'down' => $eur((int)$b['down']), 'rest' => $eur(grand($b) - (int)$b['down']), 'restdate' => $m(fmt_date(rest_date($b), true, $l)), 'ref' => $m(booking_ref($b)),
        'beds' => $m(t("house.{$b['house']}.beds", [], $l)), 'iban' => setting('iban'), 'holder' => setting('iban_name'), 'city' => setting('city'), 'address' => setting('address'), 'phone' => setting('phone'), 'email' => setting('email'),
        'down_pct' => setting('down_pct'), 'rest_weeks' => setting('rest_weeks'), 'kwh_free' => setting('kwh_free'), 'kwh_day' => (string)round((int)setting('kwh_free') / 7), 'kwh' => money((int)setting('kwh'), $l), 'wood' => money((int)setting('wood'), $l)];
    $rows = [];
    foreach (json_decode($b['quote'], true) as $x) $rows[] = '- ' . (str_starts_with($x['k'], 'rent') ? t('contract.rent', $v, $l) : t('line.' . $x['k'], ['n' => $x['n']], $l)) . ': ' . $eur((int)$x['cents']);
    $rows[] = '- ' . t('contract.borg', [], $l) . ': ' . $eur((int)$b['borg']);
    $v['costs'] = implode("\n", $rows); $v['cancel'] = t('terms.cancel', [], $l);
    $v['plan'] = t('contract.plan.' . (rest_date($b) > today() ? 'split' : 'full'), $v, $l);
    // In één keer vervangen: een gast die "{iban}" als naam invult, verandert zo niets aan het contract
    $s = strtr(t('contract.body', [], $l), array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($v)), array_values($v)));
    return trim(preg_replace(['/^[ ,]+(?=\S)/', '/(\R\s*){3,}/'], ['', "\n\n"], $s));
}
function contract_preview(array $b, ?string $l = null): string { return str_replace(["\x02", "\x03"], ['<mark>', '</mark>'], rich(make_contract($b, $l, true))); }
function contract_mail(string $s): string { return preg_replace('/^## (.*)$/m', '== $1 ==', $s); }

/** Past het voorstel aan voordat het contract de deur uit gaat. */
function update_offer(array $b, int $adults, int $children, int $rent, int $cleaning, int $borg, string $extra): ?string {
    if (!in_array($b['status'], ['requested', 'expired', 'accepted'], true) || $b['signed'] || received((int)$b['id'])) return 'Dit contract kun je niet meer aanpassen: de gast is al akkoord of heeft al betaald.';
    if ($adults < 1 || $children < 0 || $adults + $children > (int)setting('max_people')) return 'Er passen hoogstens ' . setting('max_people') . ' mensen in een huis, met minstens 1 volwassene.';
    if ($rent <= 0 || $cleaning < 0 || $borg < 0) return 'Vul een huurprijs in.';
    $q = array_values(array_filter(json_decode($b['quote'], true), fn($x) => !in_array($x['k'], ['cleaning', 'tax'], true)));
    foreach ($q as &$x) if (str_starts_with($x['k'], 'rent')) $x['cents'] = $rent; unset($x);
    if ($cleaning) $q[] = ['k' => 'cleaning', 'n' => 1, 'cents' => $cleaning];
    $n = $adults * nights($b['start'], $b['end']); $q[] = ['k' => 'tax', 'n' => $n, 'cents' => $n * (int)setting('tax')];
    $total = array_sum(array_column($q, 'cents'));
    q('UPDATE bookings SET adults=?,children=?,quote=?,total=?,borg=?,down=?,extra=? WHERE id=?', [$adults, $children, json_encode($q), $total, $borg, down_payment($total + $borg), mb_substr($extra, 0, 1000), $b['id']]);
    return null;
}
function sign_contract(int $id, string $name): void {
    if (q("UPDATE bookings SET signed=?,signed_name=? WHERE id=? AND signed IS NULL AND status='accepted'", [time(), $name, $id])->rowCount())
        mail_owner("Contract akkoord: $name", "$name is akkoord met het contract. Zodra het geld binnen is, hoor je dat ook.\n\n" . abs_url("beheer/boeking/$id"));
}
/** Een SIRET heeft 14 cijfers en een controlegetal (Luhn). */
function siret_ok(string $n): bool {
    if (!preg_match('/^\d{14}$/', $n)) return false;
    $sum = 0; foreach (str_split($n) as $i => $d) $sum += $i % 2 ? (int)$d : array_sum(str_split((string)($d * 2)));
    return $sum % 10 === 0;
}
