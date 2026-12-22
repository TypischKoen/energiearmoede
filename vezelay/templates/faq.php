<?php $cats = faq_items(); ?>
<section class="wrap phead"><h1><?= e(t('faq.title')) ?></h1><p class="big"><?= e(t('faq.intro')) ?></p>
<label class="find" hidden><?= e(t('faq.search')) ?><input type="search" autocomplete="off"></label></section>
<div class="wrap prac faqs">
  <nav aria-label="<?= e(t('faq.title')) ?>"><?php foreach ($cats as $c => $_): ?><a href="#<?= $c ?>"><?= e(t("faq.cat.$c")) ?></a><?php endforeach ?></nav>
  <div><?php foreach ($cats as $c => $list): ?><section id="<?= $c ?>"><h2><?= e(t("faq.cat.$c")) ?></h2><div class="faq"><?php foreach ($list as $x): ?>
    <details id="v<?= $x['id'] ?>"><summary><?= e($x['q']) ?></summary><div><?= rich($x['a']) ?></div></details><?php endforeach ?></div></section><?php endforeach ?>
  <p class="none" role="status" hidden><?= e(t('faq.none')) ?></p>
  <p><?= e(t('faq.more')) ?> <a href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></p></div>
</div>
