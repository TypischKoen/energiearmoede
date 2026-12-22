<?php
declare(strict_types=1);

/** Extra personen per week in centen: tarief dekt 2 volw.+2 kind. of 3 volw.; de gunstigste telt. */
function extra_people(int $a, int $c): array {
    $ea = (int)setting('extra_adult'); $ec = (int)setting('extra_child');
    $x = [max(0, $a - 2), max(0, $c - 2)]; $y = [max(0, $a - 3), $c];
    return $x[0] * $ea + $x[1] * $ec <= $y[0] * $ea + $y[1] * $ec ? $x : $y;
}
/** Eind van de stookperiode en begin ervan zijn "mm-dd". */
function is_heating_week(string $start): bool { $md = substr($start, 5); return $md < setting('heating_until') || $md >= setting('heating_from'); }

/** @return array{error?:string,lines?:array,total?:int,down?:int,borg?:int,end?:string} */
function quote(string $house, string $from, int $weeks, array $g): array {
    $a = (int)($g['adults'] ?? 2); $c = (int)($g['children'] ?? 0);
    if (!isset(HOUSES[$house])) return ['error' => 'house'];
    if (!valid_date($from) || date('N', strtotime($from)) !== '6' || $from <= today()) return ['error' => 'date'];
    if ($weeks < 1 || $weeks > 4) return ['error' => 'date'];
    if ($a < 1 || $c < 0 || $a + $c > (int)setting('max_people')) return ['error' => 'people'];
    $lines = []; $rent = 0; $heat = 0;
    for ($i = 0; $i < $weeks; $i++) {
        $d = add_days($from, 7 * $i);
        $p = val('SELECT cents FROM prices WHERE start=?', [$d]);
        if ($p === false) return ['error' => 'noprice'];
        if ($a === 1 && $c === 0 && $p <= (int)setting('solo_max')) $p = min($p, (int)setting('solo_price'));
        $rent += (int)$p; $heat += is_heating_week($d) ? 1 : 0;
    }
    $add = function (string $k, int $n, int $unit) use (&$lines) { if ($n > 0) $lines[] = ['k' => $k, 'n' => $n, 'cents' => $n * $unit]; };
    $lines[] = ['k' => 'rent', 'n' => $weeks, 'cents' => $rent];
    [$ea, $ec] = extra_people($a, $c); $end = add_days($from, 7 * $weeks);
    $n = fn(string $k, int $max) => max(0, min($max, (int)($g[$k] ?? 0)));
    $add('extra_adult', $ea * $weeks, (int)setting('extra_adult'));
    $add('extra_child', $ec * $weeks, (int)setting('extra_child'));
    $add('dog', empty($g['dog']) ? 0 : $weeks, (int)setting('dog'));
    $add('sheets_single', $n('sheets_single', 5), (int)setting('sheets_single'));
    $add('sheets_double', $n('sheets_double', $house === '26' ? 2 : 1), (int)setting('sheets_double'));
    $add('kitchen', $n('kitchen', 5), (int)setting('kitchen'));
    $add('towels', $n('towels', 7), (int)setting('towels'));
    $add('cleaning', 1, (int)setting('cleaning'));
    $add('tax', $a * 7 * $weeks, (int)setting('tax'));
    $total = array_sum(array_column($lines, 'cents')); $borg = (int)setting('borg') + $heat * (int)setting('borg_heating');
    return ['lines' => $lines, 'total' => $total, 'down' => down_payment($total + $borg), 'borg' => $borg, 'end' => $end];
}
