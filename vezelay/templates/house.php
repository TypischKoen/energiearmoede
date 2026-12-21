<?php $ph = photos($h); $o = $h === '26' ? '28' : '26'; $n = house_name($h);
$tour = ['26' => 'https://momento360.com/e/uc/37b3da78a28d4489b8c12bd9b66f1748', '28' => 'https://momento360.com/e/uc/d966ff8f789646809c86fcf424c2ba4d'][$h]; ?>
<article class="house h<?= $h ?>">
  <header class="house-top">
    <?php if ($ph) echo img($ph[0]['file'], $ph[0]['alt'], '100vw', true, (int)$ph[0]['w'], (int)$ph[0]['h']) ?>
    <div class="wrap"><?= plate($h, 'big') ?><h1><?= e(t("house.$h.title")) ?></h1></div>
  </header>
  <div class="wrap two">
    <div class="prose"><?= rich(t("house.$h.body")) ?></div>
    <aside><h2><?= e(t('house.facts')) ?></h2><?= rich(t("house.$h.facts")) ?><a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('house.cta')) ?></a></aside>
  </div>
  <section class="gallery wrap" aria-label="<?= e(t('house.photos', ['house' => $n])) ?>">
    <?php foreach (array_slice($ph, 1) as $p): ?><a href="<?= e(url($p['file'] . '-1800.webp')) ?>"><?= img($p['file'], $p['alt'], '(max-width:700px) 100vw, 50vw', false, (int)$p['w'], (int)$p['h']) ?><span><?= e($p['alt']) ?></span></a><?php endforeach ?>
  </section>
  <div class="wrap two know">
    <section><h2><?= e(t('house.know')) ?></h2><?= rich(t("house.$h.know")) ?></section>
    <section><h2><?= e(t('house.plan')) ?></h2><a class="planlink" href="<?= e(url("assets/img/plan-$h.webp")) ?>"><img src="<?= e(url("assets/img/plan-$h.webp")) ?>" alt="<?= e(t('house.plan') . ' ' . $n) ?>" loading="lazy" width="1827" height="1012"></a>
      <p><a class="more" href="<?= $tour ?>" rel="noopener"><?= e(t('house.360')) ?></a><br><small><?= e(t('house.360note')) ?></small></p></section>
  </div>
  <a class="other h<?= $o ?>" href="<?= e(page_url($o)) ?>"><?= plate($o, 'big') ?><span><?= e(t('house.other', ['house' => house_name($o)])) ?></span></a>
</article>
