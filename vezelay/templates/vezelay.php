<section class="hero"><?= pic('winter', t('nav.vezelay'), '100vw', true) ?><div class="wrap"><h1><?= e(t('vez.title')) ?></h1><p><?= e(t('vez.intro')) ?></p></div></section>
<section class="wrap split"><div class="prose first"><h2><?= e(t('vez.light')) ?></h2><?= rich(t('vez.light.t')) ?></div><?= nave_pic('(max-width:860px) 100vw, 45vw') ?></section>
<section class="wrap split rev"><?= pic('koor', t('vez.title'), '(max-width:860px) 100vw, 45vw') ?><div class="prose"><h2><?= e(t('vez.visit')) ?></h2><?= rich(t('vez.visit.t')) ?><h3><?= e(t('vez.practical')) ?></h3><?= rich(t('vez.practical.t')) ?></div></section>
<?php $caps = table_rows(t('vez.capitals'), 4); $at = []; foreach ($caps as [$c, $n]) if (preg_match('/^([LR])([1-9])$/', $c, $m)) $at[$m[1]][$m[2]][] = $n; ?>
<section class="stones"><div class="wrap">
  <div class="plancol"><h2><?= e(t('vez.stones')) ?></h2><?= rich(t('vez.stones.t')) ?></div>
  <div class="church" role="img" aria-label="<?= e(implode('. ', array_map(fn($c) => "$c[1]: $c[2]", $caps))) ?>">
    <div class="apse"><?= e(t('vez.plan.choir')) ?></div>
    <div class="side"><b><?= e(t('vez.plan.left')) ?></b><b><?= e(t('vez.plan.right')) ?></b></div>
    <?php for ($i = 9; $i >= 1; $i--): ?><div class="bay"><?php foreach (['L', 'R'] as $s): $n = $at[$s][$i] ?? []; ?><span class="who<?= $s ?>"><?= implode('<br>', array_map('e', $n)) ?></span><i class="pier<?= $s ?><?= $n ? ' on' : '' ?>"><?= $i ?></i><?php endforeach; if ($i === 5): ?><em><?= e(t('vez.plan.nave')) ?></em><?php endif ?></div>
    <?php endfor ?><div class="door"><?= e(t('vez.plan.door')) ?></div>
  </div>
  <details class="fold"><summary><?= e(t('vez.stones.open')) ?></summary><ul class="caps"><?php foreach ($caps as [$c, $n, $where, $x]): ?><li><h3><?= e($n) ?></h3><p class="where"><?= e($where) ?></p><p><?= e($x) ?></p></li><?php endforeach ?></ul></details>
  <div class="srcs"><?= rich(t('vez.stones.src')) ?></div>
</div></section>
<section class="wrap split"><div class="prose"><h2><?= e(t('vez.mary')) ?></h2><?= rich(t('vez.mary.t')) ?></div><?= pic('luchtfoto', t('nav.vezelay'), '(max-width:860px) 100vw, 45vw') ?></section>
<section class="wrap split rev"><?= pic('pad', '', '(max-width:860px) 100vw, 45vw') ?><div class="prose"><h2><?= e(t('vez.quiet')) ?></h2><?= rich(t('vez.quiet.t')) ?><p><a class="more" href="<?= e(tip_url('walk')) ?>"><?= e(t('tip.walk.head')) ?></a><br><a class="more" href="<?= e(tip_url('pilgrim')) ?>"><?= e(t('tip.pilgrim.head')) ?></a></p></div></section>
<section class="wrap"><h2><?= e(t('stories.title')) ?></h2><div class="tales"><?php require __DIR__ . '/tales.php' ?></div></section>
