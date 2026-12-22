<?php $ph = photos($h); $o = $h === '26' ? '28' : '26'; $n = house_name($h); $low = price_range(); $op = photos($o)[0] ?? null;
$tour = ['26' => 'https://momento360.com/e/uc/37b3da78a28d4489b8c12bd9b66f1748', '28' => 'https://momento360.com/e/uc/d966ff8f789646809c86fcf424c2ba4d'][$h]; ?>
<section class="hero">
  <?php if ($ph) echo img($ph[0]['file'], $ph[0]['alt'], '100vw', true, (int)$ph[0]['w'], (int)$ph[0]['h']) ?>
  <div class="wrap"><h1><span class="nr"><?= $h ?></span> <?= e($n) ?></h1><p><?= e(t("house.$h.title")) ?></p></div>
</section>
<div class="wrap two house">
  <div class="prose first"><?= rich(t("house.$h.body")) ?></div>
  <aside><h2><?= e(t('house.facts')) ?></h2><?= rich(t("house.$h.facts")) ?><h3><?= e(t('house.sleep')) ?></h3><p><?= e(t("house.$h.beds")) ?></p>
    <?php if ($low): ?><p class="pr"><?= e(t('house.from', ['price' => money($low[0])])) ?></p><?php endif ?><a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('house.cta')) ?></a></aside>
</div>
<section class="gallery" aria-label="<?= e(t('house.photos', ['house' => $n])) ?>">
  <?php foreach (array_slice($ph, 1) as $p): ?><a href="<?= e(url($p['file'] . '-1800.webp')) ?>" style="--r:<?= round($p['w'] / $p['h'], 3) ?>"><?= img($p['file'], $p['alt'], '(max-width:700px) 100vw, 50vw', false, (int)$p['w'], (int)$p['h']) ?><span aria-hidden="true"><?= e($p['alt']) ?></span></a><?php endforeach ?>
</section>
<?php if (count($ph) > 6): ?><p class="wrap allpics" hidden><button class="recalc" type="button"><?= e(t('house.all', ['n' => count($ph) - 1])) ?></button></p><?php endif ?>
<section class="wrap rooms"><h2><?= e(t('house.rooms')) ?></h2><div><?= rich(t("house.$h.rooms")) ?></div></section>
<div class="wrap two know">
  <section><h2><?= e(t('house.know')) ?></h2><?= rich(t("house.$h.know")) ?></section>
  <section><h2><?= e(t('house.plan')) ?></h2><a class="planlink" href="<?= e(url("assets/img/plan-$h.webp")) ?>"><img src="<?= e(url("assets/img/plan-$h.webp")) ?>" alt="<?= e(t('house.plan') . ' ' . $n) ?>" loading="lazy" width="1827" height="1012"></a>
    <p><a class="more" href="<?= $tour ?>" rel="noopener"><?= e(t('house.360')) ?></a><br><small><?= e(t('house.360note')) ?></small></p></section>
</div>
<a class="other" href="<?= e(page_url($o)) ?>"><?php if ($op) echo img($op['file'], '', '100vw', false, (int)$op['w'], (int)$op['h']) ?><span class="wrap"><?= e(t('house.other', ['house' => house_name($o)])) ?></span></a>
<?php if ($low): ?><p class="stick"><span><?= e(t('house.stick', ['price' => money($low[0])])) ?></span><a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a></p><?php endif ?>
