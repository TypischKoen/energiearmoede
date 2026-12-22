<section class="hero low"><?= pic('ochtend', t('river.4.t'), '100vw', true) ?><div class="wrap"><h1><?= e(t('area.title')) ?></h1><p><?= e(t('area.intro')) ?></p></div></section>
<?php require __DIR__ . '/river.php' ?>
<section class="wrap walks" id="walk">
  <div><h2><?= e(t('area.walk')) ?></h2><?= rich(t('area.walk.t')) ?></div>
  <?php require __DIR__ . '/walklist.php' ?>
</section>
<section class="wrap walks" id="trips">
  <div><h2><?= e(t('area.trips')) ?></h2><?= rich(t('area.trips.t')) ?><?= pic('opgraving', 'Les Fontaines Salées', '(max-width:860px) 100vw, 35vw') ?></div>
  <ul><?php foreach (table_rows(t('area.trips.list'), 4) as [$n, $d, $x, $u]): ?><li><h3><?php if (str_starts_with($u, 'https://')): ?><a href="<?= e($u) ?>" rel="noopener"><?= e($n) ?></a><?php else: echo e($n); endif ?></h3><span><?= e($d) ?></span><p><?= e($x) ?></p></li><?php endforeach ?></ul>
</section>
<section class="seasons wrap">
  <h2><?= e(t('season.title')) ?></h2>
  <div tabindex="0" role="group" aria-label="<?= e(t('season.title')) ?>"><?php foreach (['spring' => ['lente', [3, 4, 5]], 'summer' => ['zomer', [6, 7, 8]], 'autumn' => ['herfst', [9, 10, 11]], 'winter' => ['winter', [12, 1, 2]]] as $k => [$f, $m]): $r = price_range($m); ?>
    <article class="s-<?= $k ?>"><?= pic($f, '', '(max-width:860px) 75vw, 25vw') ?><h3><?= e(t("season.$k")) ?></h3><p><?= e(t("season.$k.t")) ?></p>
    <?php if ($r): ?><p class="pr"><?= e(t($r[0] === $r[1] ? 'season.price1' : 'season.price', ['low' => money($r[0]), 'high' => money($r[1])])) ?></p><?php endif ?></article><?php endforeach ?></div>
</section>
<div class="wide"><?= pic('schelp', '', '100vw') ?></div>
<div class="wrap areas"><?php foreach (['canoe' => 'kano', 'swim' => 'zomer', 'bike' => 'koolzaad', 'eat' => 'wijngaard', 'kids' => 'kinderen-kano', 'nature' => 'bospad'] as $k => $f): ?>
  <section id="<?= $k ?>"><?= pic($f, '', '(max-width:860px) 100vw, 55vw') ?><div><h2><?= e(t("area.$k")) ?></h2><?= rich(t("area.$k.t")) ?><?php if (isset(TIP_PAGES[$k])): ?><p><a class="more" href="<?= e(tip_url($k)) ?>"><?= e(t("tip.$k.head")) ?></a></p><?php endif ?></div></section><?php endforeach ?></div>
<section class="wrap"><h2><?= e(t('tip.title')) ?></h2><div class="tales tips"><?php require __DIR__ . '/tips.php' ?></div></section>
