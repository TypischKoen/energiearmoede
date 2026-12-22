<?php
// De Cure als getekende kaart: van het Lac du Crescent tot Arcy. Elke stop heeft een plek op de bocht (0 is boven, 220 is onder).
// De tekeningen staan los van de rivier, zodat ze niet mee uitrekken.
$bend = [[-60, 44], [168, 152], [282, 64], [436, 186], [634, 48], [846, 180], [1022, 40], [1204, 172], [1388, 82], [1500, 104]]; // de buitenbochten
$path = fn(bool $down): string => array_reduce(array_keys($bend), function ($o, $i) use ($bend, $down) {
    [$x, $y] = $bend[$i]; $q = fn($a, $b) => $down ? round($b, 1) . ' ' . round($a, 1) : round($a, 1) . ' ' . round($b, 1);
    if (!$i) return 'M' . $q($x, $y);
    [$u, $v] = $bend[$i - 1]; $d = ($x - $u) * .46;
    return $o . 'C' . $q($u + $d, $v) . ' ' . $q($x - $d, $y) . ' ' . $q($x, $y);
}, '');
$ys = []; // hoe hoog de rivier ligt bij elke stop
for ($i = 1; $i <= 7; $i++) { $x = 200 * $i - 100; $k = 1; while ($bend[$k][0] < $x) $k++;
    [[$u, $v], [$w, $z]] = [$bend[$k - 1], $bend[$k]]; [$lo, $hi] = [0, 1];
    for ($n = 0; $n < 20; $n++) { $m = ($lo + $hi) / 2; $r = 1 - $m; $r * $r * $m * 1.38 + $r * $m * $m * 1.62 + $m ** 3 < ($x - $u) / ($w - $u) ? $lo = $m : $hi = $m; }
    $ys[$i] = $v + ($z - $v) * (3 * $lo * $lo - 2 * $lo ** 3); }
$to = [1 => page_url('area') . '#swim', tip_url('canoe'), page_url('area') . '#trips', tip_url('village'), tip_url('canoe'), page_url('practical') . '#train', tip_url('kids')];
$draw = [1 => // parasol aan het meer
    '<path d="M14 33a18 18 0 0 1 35-7"/><path d="M14 33l35-7M31 9l9 40M22 31c-1-9 3-17 9-22c8 3 13 9 14 18"/><path d="M8 55c5-4 9-4 14 0s9 4 14 0s9-4 14 0s7 3 10 1"/>',
    // stuwdam
    '<path d="M6 17h52M11 17l3 32h36l3-32"/><path d="M22 17l1 32M32 17v32M42 17l-1 32" /><path d="M27 24v18M37 24v18" stroke-dasharray="3 4"/><path d="M6 57c5-4 9-4 14 0s9 4 14 0s9-4 14 0s7 3 10 1"/>',
    // la Roche Percée, een rots met een gat
    '<path d="M5 57c3-9 3-19 8-27c4-7 8-15 17-17c7-2 10 3 16 4c7 2 8 10 10 18c2 8 2 15 4 22"/><path d="M23 57c-2-10 0-24 9-25s13 13 11 25"/><path d="M14 40c3-1 5-3 6-6M48 24c-3 0-5 2-6 4M50 41c-2 0-3 1-4 3"/>',
    // twee huizen, met de basiliek op de heuvel erachter
    '<path class="far" d="M2 74C22 68 30 50 48 42C62 36 78 34 92 35C108 36 118 46 128 56C136 64 146 70 158 73"/><path class="far" d="M58 38V25h5v-9l3-4l3 4v9h18l4 4v7M69 25v11M76 30v3M82 30v3"/><path class="wit" d="M46 88V63l15-15l15 15v25zM76 88V64l5-7h27l6 9v22z"/><path d="M46 88V63l15-15l15 15v25M42 67l19-19l19 19M76 88V66M80 57h28l7 10H76l5-10M115 67v21"/><path d="M57 88V75h8v13M57 60h8v7h-8zM84 74h7v7h-7zM100 74h7v7h-7zM103 57v-7h5v7M34 88h92"/>',
    // kop koffie
    '<path d="M15 28h29v10a14 14 0 0 1-14 14h-1a14 14 0 0 1-14-14zM44 31h4a6 6 0 0 1 0 12h-5M10 57h39"/><path d="M24 21c-4-4 3-6 0-11M34 21c-4-4 3-6 0-11"/>',
    // treintje
    '<path d="M7 15h33c10 0 16 9 17 19l1 11H7zM7 34h50"/><path d="M13 21h9v8h-9zM28 21h9v8h-9zM43 21h4c3 2 5 5 6 8H43z"/><circle cx="17" cy="49" r="4"/><circle cx="29" cy="49" r="4"/><circle cx="47" cy="49" r="4"/><path d="M4 57h56"/>',
    // mammoet
    '<path d="M61 41c-2-9-7-15-15-17c-1-8-7-13-14-12c-4 0-7 3-9 6C13 19 6 26 5 37c0 7-1 13 1 20h8c0-5 1-8 3-10c5 2 11 2 16 0c1 3 2 6 2 10h8c0-5 0-9 2-13"/><path d="M24 24c-8 6-9 14-5 20c1 5 0 10-4 12c-3 1-5-1-5-3M20 42c3 6 9 8 14 4M27 27v.5M31 20c5 2 6 8 3 13"/>'];
?>
<section class="river<?= $page === 'home' ? ' mist' : '' ?>">
  <?php if ($page === 'home'): ?><div class="fog"><?= pic('kano', '') ?></div><?php endif ?>
  <div class="wrap"><h2><?= e(t('river.title')) ?></h2><p><?= e(t('river.intro')) ?></p></div>
  <div class="course">
    <svg class="flow across" viewBox="0 0 1400 220" preserveAspectRatio="none" aria-hidden="true"><path d="<?= $path(false) ?>"/></svg>
    <svg class="flow down" viewBox="0 0 220 1400" preserveAspectRatio="none" aria-hidden="true"><path d="<?= $path(true) ?>"/></svg>
    <ol><?php for ($i = 1; $i <= 7; $i++): $home = $i === 4; ?><li style="--y:<?= round($ys[$i] / 220, 3) ?>"<?= $home ? ' class="here"' : '' ?>>
      <svg class="pict" viewBox="0 0 <?= $home ? '160 92' : '64 64' ?>" aria-hidden="true"><?= $draw[$i] ?></svg><span class="spot"><i class="<?= $home ? 'nrs' : 'dot' ?>"><?= $home ? '<b>26</b><b>28</b>' : '' ?></i></span>
      <span class="say"><a href="<?= e($to[$i]) ?>"><?= e(t("river.$i")) ?></a><span><?= e(t("river.$i.t")) ?></span></span></li><?php endfor ?></ol>
    <a class="boat" hidden href="<?= e(tip_url('canoe')) ?>" aria-label="<?= e(t('tip.canoe.head')) ?>"><svg viewBox="0 0 84 24" aria-hidden="true"><path class="wake" d="M22 6C14 4 8 3 1 1M22 18C14 20 8 21 1 23" /><path d="M25 12C38 1 70 1 83 12C70 23 38 23 25 12Z" fill="#b3261e" stroke="#5b1511"/><path d="M34 12C44 6 64 6 74 12C64 18 44 18 34 12Z" fill="#3a1210"/><circle cx="50" cy="12" r="4.2" fill="#e8b04a"/><path d="M57 -3L52 27" stroke="#d9c7a3" stroke-width="2.2"/></svg></a>
  </div>
  <?php if ($page === 'home'): ?><p class="wrap onward"><a class="more" href="<?= e(page_url('area')) ?>"><?= e(t('river.more')) ?></a> <a class="more" href="<?= e(page_url('stories')) ?>"><?= e(t('stories.title')) ?></a></p><?php endif ?>
</section>
