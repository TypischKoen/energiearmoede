<?php $free = array_filter(weeks(), fn($w) => in_array(true, $w['free'], true)); $low = price_range(); ?>
<?php $sky = sky() ?><section class="hero sky-<?= $sky['part'] ?>">
  <?= pic('rivier-herfst', t('river.4.t'), '(max-aspect-ratio:2/1) 220vh, 100vw', true) ?><?= sky_layer($sky) ?>
  <div class="wrap"><h1><?= e(t('hero.title')) ?></h1><p><?= e(t('hero.sub')) ?></p></div>
</section>
<?php if ($free): ?>
<form class="pickbar" action="<?= e(page_url('book')) ?>#aanvraag" method="get">
  <label><?= e(t('hero.house')) ?><select name="house"><?php foreach (HOUSES as $h => $_): ?><option value="<?= $h ?>"><?= $h ?>, <?= e(house_name((string)$h)) ?></option><?php endforeach ?></select></label>
  <label><?= e(t('hero.week')) ?><select name="from"><?php foreach ($free as $w): ?><option value="<?= $w['start'] ?>" data-free="<?= implode(' ', array_keys(array_filter($w['free']))) ?>"><?= e(week_label($w['start'], $w['end'], true) . ', ' . money((int)$w['cents'])) ?></option><?php endforeach ?></select></label>
  <button class="btn"><?= e(t('hero.go')) ?></button>
</form>
<?php endif ?>

<section class="wrap intro">
  <p class="big"><?= e(t('home.intro')) ?></p>
  <div><?= rich(t('home.body')) ?><?= rich(t('home.facts')) ?><?php if ($low): ?><p><a href="<?= e(page_url('book')) ?>"><?= e(t('home.from', ['price' => money($low[0])])) ?></a></p><?php endif ?></div>
</section>

<section class="duo"><?php foreach (HOUSES as $h => $_): $h = (string)$h; $ph = photos($h); $big = array_shift($ph);
  // Klein eronder: de tweede foto en een vaste. Is die weggehaald, dan de derde
  $two = array_splice($ph, 0, 1); $pick = array_filter($ph, fn($p) => $p['file'] === HOME_PHOTO[$h]); $two[] = reset($pick) ?: ($ph[0] ?? null); ?>

  <article>
    <?php if ($big): ?><a class="big-im" href="<?= e(page_url($h)) ?>" tabindex="-1" aria-hidden="true"><?= img($big['file'], '', '(max-width:860px) 100vw, 50vw', false, (int)$big['w'], (int)$big['h']) ?></a><?php endif ?>
    <div class="txt">
      <h2><span class="nr"><?= $h ?></span> <?= e(house_name($h)) ?></h2>
      <p><?= e(t("house.$h.short")) ?></p>
      <div class="pair"><?php foreach (array_filter($two) as $p) echo img($p['file'], $p['alt'], '(max-width:860px) 45vw, 22vw', false, (int)$p['w'], (int)$p['h']) ?></div>
      <a class="more" href="<?= e(page_url($h)) ?>"><?= e(t('house.more', ['house' => house_name($h)])) ?></a>
    </div>
  </article><?php endforeach ?>

</section>

<section class="wrap compare" id="vergelijk">
  <div class="top2"><h2><?= e(t('cmp.title')) ?></h2><div><p><?= e(t('cmp.intro')) ?></p><?php if ($low): ?><p class="pr"><?= e(t('cmp.both', price_vars() + ['low' => money($low[0]), 'high' => money($low[1])])) ?></p><?php endif ?></div></div>
  <?php // De rollen staan erbij omdat display:grid ze in sommige browsers weghaalt ?><table role="table"><thead role="rowgroup"><tr role="row"><td role="cell"></td><?php foreach (HOUSES as $h => $_): ?><th scope="col" role="columnheader"><span class="nr"><?= $h ?></span> <?= e(house_name((string)$h)) ?></th><?php endforeach ?></tr></thead><tbody role="rowgroup">
  <?php foreach (['beds', 'sleep', 'out', 'car', 'kitchen', 'toilet', 'kids', 'fun', 'best'] as $k): ?>
    <tr role="row"><th scope="row" role="rowheader"><?= e(t("cmp.$k")) ?></th><td role="cell"><?= e(t("cmp.$k.26")) ?></td><td role="cell" data-l="<?= e(t("cmp.$k")) ?>"><?= e(t("cmp.$k.28")) ?></td></tr>
  <?php endforeach ?></tbody></table>
</section>

<?php $rv = rows('SELECT * FROM reviews WHERE visible=1 ORDER BY sort,id LIMIT 4');
// Een vertaling als die er is, anders het Nederlands
$rv = array_map(fn($r) => $r + ['own' => lang() === 'nl' ? '' : (json_decode($r['tr'], true)[lang()] ?? '')], $rv); if ($rv): ?>
<section class="reviews"><div class="wrap">
  <h2><?= e(t('reviews.title')) ?></h2>
  <div class="cols"><?php foreach ($rv as $r): ?><figure><blockquote<?= lang() !== 'nl' && $r['own'] === '' ? ' lang="nl"' : '' ?>><?= e($r['own'] ?: $r['body']) ?></blockquote><figcaption><?= e($r['name']) ?>, <?= e(month_name($r['date']) . ' ' . substr($r['date'], 0, 4)) ?></figcaption></figure><?php endforeach ?></div>
  <p class="src"><?= e(t(array_filter(array_column($rv, 'own')) ? 'reviews.src.tr' : 'reviews.src')) ?>. <a href="https://search.google.com/local/reviews?placeid=ChIJWRNbzjMf7kcRgVVFkwyI38M" rel="noopener"><?= e(t('reviews.all')) ?></a></p>
</div></section>
<?php endif ?>

<section class="seasons wrap">
  <h2><?= e(t('season.title')) ?></h2>
  <div tabindex="0" role="group" aria-label="<?= e(t('season.title')) ?>"><?php foreach (['spring' => ['lente', [3, 4, 5]], 'summer' => ['zomer', [6, 7, 8]], 'autumn' => ['herfst', [9, 10, 11]], 'winter' => ['winter', [12, 1, 2]]] as $k => [$f, $m]): $r = price_range($m); ?>
    <article class="s-<?= $k ?>"><?= pic($f, '', '(max-width:860px) 75vw, 25vw') ?><h3><?= e(t("season.$k")) ?></h3><p><?= e(t("season.$k.t")) ?></p>
    <?php if ($r): ?><p class="pr"><?= e(t($r[0] === $r[1] ? 'season.price1' : 'season.price', ['low' => money($r[0]), 'high' => money($r[1])])) ?></p><?php endif ?></article><?php endforeach ?></div>
</section>

<section class="how"><div class="wrap">
  <div><h2><?= e(t('home.how.title')) ?></h2>
  <ol><?php foreach (table_rows(t('home.how', price_vars()), 2) as [$a, $b]): ?><li><h3><?= e($a) ?></h3><p><?= e($b) ?></p></li><?php endforeach ?></ol></div>
  <?php if ($x = example_week()): ?><aside><h3><?= e(t('home.example')) ?></h3><p><?= e(t('home.example.t', ['week' => week_label($x['start'], $x['end'], true)])) ?></p><?= quote_html($x['quote']) ?>
  <a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a></aside><?php endif ?>
</div></section>

<section class="wrap ask"><div><h2><?= e(t('home.faq')) ?></h2><p><a class="more" href="<?= e(page_url('faq')) ?>"><?= e(t('home.faq.all')) ?></a></p></div>
  <div class="faq"><?php $qs = faq_items(); foreach ([['boek', 1], ['boek', 7], ['bed', 1], ['gezin', 2], ['water', 0], ['reis', 2]] as [$c, $i]): if (!isset($qs[$c][$i])) continue; ?><details><summary><?= e($qs[$c][$i]['q']) ?></summary><div><?= rich($qs[$c][$i]['a']) ?></div></details><?php endforeach ?></div>
</section>

<section class="nave">
  <?= nave_pic('(max-width:860px) 100vw, 50vw') ?>
  <div><h2><?= e(t('home.vez.title')) ?></h2><?= rich(t('home.vez.t')) ?><a class="more" href="<?= e(page_url('vezelay')) ?>"><?= e(t('home.vez.cta')) ?></a></div>
</section>

<?php require __DIR__ . '/river.php' ?>

<section class="wrap"><h2><?= e(t('tip.title')) ?></h2><div class="tales tips"><?php $few = ['do', 'village', 'eat', 'canoe']; require __DIR__ . '/tips.php' ?></div><p class="all"><a class="more" href="<?= e(page_url('area')) ?>"><?= e(t('river.more')) ?></a></p></section>

<section class="wrap"><h2><?= e(t('stories.title')) ?></h2><div class="tales verh"><?php require __DIR__ . '/tales.php' ?></div></section>

<section class="koert">
  <?= pic('ochtend', '', '100vw') ?>
  <div class="wrap"><div><h2><?= e(t('koert.title')) ?></h2><?= rich(t('koert.body')) ?><a class="more" href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></div></div>
</section>
