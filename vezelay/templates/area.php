<?php $pics = ['vezelay' => ['o-basiliek', 1800, 1350], 'walk' => ['o-schelp', 1280, 720], 'canoe' => ['o-kano', 1280, 720], 'swim' => ['o-dorp', 1800, 1048], 'eat' => ['r-terras', 1280, 920], 'travel' => ['o-bos', 1280, 720], 'bike' => ['o-klaprozen', 1280, 920], 'trips' => ['o-brug', 1280, 920]]; ?>
<section class="area-top"><?= img('assets/img/o-herfst', t('area.title'), '100vw', true, 1800, 810) ?><div class="wrap"><h1><?= e(t('area.title')) ?></h1><p class="lead"><?= e(t('area.intro')) ?></p></div></section>
<?php require __DIR__ . '/river.php' ?>
<div class="wrap areas"><?php foreach (['vezelay', 'walk', 'canoe', 'swim', 'bike', 'eat', 'trips', 'travel'] as $k): ?>
  <section class="a-<?= $k ?>"><?php if (isset($pics[$k])) echo img('assets/img/' . $pics[$k][0], t("area.$k"), '(max-width:800px) 100vw, 45vw', false, $pics[$k][1], $pics[$k][2]) ?><div><h2><?= e(t("area.$k")) ?></h2><?= rich(t("area.$k.t")) ?></div></section><?php endforeach ?></div>
