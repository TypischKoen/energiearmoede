<section class="hero low"><?= pic(TIP_PAGES[$story][0], t("tip.$story.head"), '100vw', true) ?><div class="wrap"><h1><?= kop(t("tip.$story.head")) ?></h1><p><?= e(t("tip.$story.intro")) ?></p></div></section>
<article class="tale"><div class="wrap prose bits"><p class="up"><a class="more" href="<?= e(page_url('area')) ?>"><?= e(t('area.title')) ?></a></p><?php foreach (preg_split('/(?=<h2>)/', str_replace(['<h3>', '</h3>'], ['<h2>', '</h2>'], rich(t("tip.$story.body", tip_vars()))), -1, PREG_SPLIT_NO_EMPTY) as $x) echo "<section>$x</section>" ?></div></article>
<?php if ($story === 'walk'): ?><section class="wrap walks"><div><h2><?= e(t('area.walk')) ?></h2></div><?php require __DIR__ . '/walklist.php' ?></section><?php endif ?>
<?php if ($story === 'canoe') require __DIR__ . '/river.php' ?>
<section class="wrap stay"><h2><?= e(t('hero.title')) ?></h2><p><?= e(t('stories.stay.t')) ?></p><p><a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a></p></section>
<section class="wrap"><h2><?= e(t('tip.more')) ?></h2><div class="tales"><?php require __DIR__ . '/tips.php' ?></div></section>
