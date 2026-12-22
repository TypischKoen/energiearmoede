<?php $ks = ['car', 'train', 'pack', 'shop', 'market', 'waste', 'heat', 'health', 'house']; $v = price_vars(); ?>
<section class="wrap phead"><h1><?= e(t('prac.title')) ?></h1><p class="big"><?= e(t('prac.intro')) ?></p></section>
<div class="wrap prac">
  <nav aria-label="<?= e(t('prac.title')) ?>"><?php foreach ($ks as $k): ?><a href="#<?= $k ?>"><?= e(t("prac.$k")) ?></a><?php endforeach ?></nav>
  <div><?php foreach ($ks as $k): ?><section id="<?= $k ?>"><h2><?= e(t("prac.$k")) ?></h2><?= rich(t("prac.$k.t", $v)) ?></section><?php endforeach ?>
  <section><h2><?= e(t('prac.faq')) ?></h2><p><a class="more" href="<?= e(page_url('faq')) ?>"><?= e(t('prac.faq.cta')) ?></a></p></section></div>
</div>
