<section class="hero low"><?= pic('ochtend', t('river.4.t'), '100vw', true) ?><div class="wrap"><h1><?= e(t('area.title')) ?></h1><p><?= e(t('area.intro')) ?></p></div></section>
<?php require __DIR__ . '/river.php' ?>
<section class="wrap walks" id="walk">
  <div><h2><?= e(t('area.walk')) ?></h2><?= rich(t('area.walk.t')) ?></div>
  <ul><?php foreach (preg_split('/\R/', t('area.walks')) as $w): [$n, $d, $x, $u] = array_map('trim', explode('|', $w)) + ['', '', '', '']; if ($n === '') continue; ?>
    <li><h3><?php if (str_starts_with($u, 'https://')): ?><a href="<?= e($u) ?>" rel="noopener"><?= e($n) ?></a><?php else: echo e($n); endif ?></h3><span><?= e($d) ?></span><p><?= e($x) ?></p></li><?php endforeach ?></ul>
</section>
<section class="wrap walks" id="trips">
  <div><h2><?= e(t('area.trips')) ?></h2><?= rich(t('area.trips.t')) ?><?= pic('opgraving', 'Les Fontaines Salées', '(max-width:860px) 100vw, 35vw') ?></div>
  <ul><?php foreach (table_rows(t('area.trips.list'), 4) as [$n, $d, $x, $u]): ?><li><h3><?php if (str_starts_with($u, 'https://')): ?><a href="<?= e($u) ?>" rel="noopener"><?= e($n) ?></a><?php else: echo e($n); endif ?></h3><span><?= e($d) ?></span><p><?= e($x) ?></p></li><?php endforeach ?></ul>
</section>
<div class="wide"><?= pic('schelp', '', '100vw') ?></div>
<div class="wrap areas"><?php foreach (['canoe' => 'kano', 'swim' => 'zomer', 'bike' => 'koolzaad', 'eat' => 'wijngaard', 'kids' => 'kinderen-kano', 'nature' => 'bospad'] as $k => $f): ?>
  <section id="<?= $k ?>"><?= pic($f, '', '(max-width:860px) 100vw, 55vw') ?><div><h2><?= e(t("area.$k")) ?></h2><?= rich(t("area.$k.t")) ?></div></section><?php endforeach ?></div>
