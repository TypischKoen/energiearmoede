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

<section class="duo"><?php foreach (HOUSES as $h => $_): $h = (string)$h; $big = photos($h)[0] ?? null; ?>

  <article>
    <?php if ($big): ?><a class="big-im" href="<?= e(page_url($h)) ?>" tabindex="-1" aria-hidden="true"><?= img($big['file'], '', '(max-width:860px) 100vw, 50vw', false, (int)$big['w'], (int)$big['h']) ?></a><?php endif ?>
    <div class="txt">
      <h2><span class="nr"><?= $h ?></span> <?= e(house_name($h)) ?></h2>
      <p><?= e(t("house.$h.short")) ?></p>
      <a class="more" href="<?= e(page_url($h)) ?>"><?= e(t('house.more', ['house' => house_name($h)])) ?></a>
    </div>
  </article><?php endforeach ?>

</section>

<section class="wrap compare"><details id="vergelijk"><summary><h2><?= e(t('cmp.title')) ?></h2></summary>
  <div class="lead2"><p><?= e(t('cmp.intro')) ?></p><?php if ($low): ?><p class="pr"><?= e(t('cmp.both', price_vars() + ['low' => money($low[0]), 'high' => money($low[1])])) ?></p><?php endif ?></div>
  <?php // De rollen staan erbij omdat display:grid ze in sommige browsers weghaalt ?><table role="table"><thead role="rowgroup"><tr role="row"><td role="cell"></td><?php foreach (HOUSES as $h => $_): ?><th scope="col" role="columnheader"><span class="nr"><?= $h ?></span> <?= e(house_name((string)$h)) ?></th><?php endforeach ?></tr></thead><tbody role="rowgroup">
  <?php foreach (['beds', 'sleep', 'out', 'car', 'kitchen', 'toilet', 'kids', 'fun', 'best'] as $k): ?>
    <tr role="row"><th scope="row" role="rowheader"><?= e(t("cmp.$k")) ?></th><td role="cell"><?= e(t("cmp.$k.26")) ?></td><td role="cell" data-l="<?= e(t("cmp.$k")) ?>"><?= e(t("cmp.$k.28")) ?></td></tr>
  <?php endforeach ?></tbody></table>
</details></section>

<?php $rv = rows('SELECT * FROM reviews WHERE visible=1 ORDER BY sort,id LIMIT 3');
// Een vertaling als die er is, anders het Nederlands
$rv = array_map(fn($r) => $r + ['own' => lang() === 'nl' ? '' : (json_decode($r['tr'], true)[lang()] ?? '')], $rv); if ($rv): ?>
<section class="reviews"><div class="wrap">
  <h2><?= e(t('reviews.title')) ?></h2>
  <div class="cols"><?php foreach ($rv as $r): ?><figure><blockquote<?= lang() !== 'nl' && $r['own'] === '' ? ' lang="nl"' : '' ?>><?= e($r['own'] ?: $r['body']) ?></blockquote><figcaption><?= e($r['name']) ?>, <?= e(month_name($r['date']) . ' ' . substr($r['date'], 0, 4)) ?></figcaption></figure><?php endforeach ?></div>
  <p class="src"><?= e(t(array_filter(array_column($rv, 'own')) ? 'reviews.src.tr' : 'reviews.src')) ?>. <a href="https://search.google.com/local/reviews?placeid=ChIJWRNbzjMf7kcRgVVFkwyI38M" rel="noopener"><?= e(t('reviews.all')) ?></a></p>
</div></section>
<?php endif ?>

<section class="nave">
  <?= nave_pic('(max-width:860px) 100vw, 50vw') ?>
  <div><h2><?= e(t('home.vez.title')) ?></h2><?= rich(t('home.vez.t')) ?><a class="more" href="<?= e(page_url('vezelay')) ?>"><?= e(t('home.vez.cta')) ?></a></div>
</section>

<section class="wrap near"><h2><?= e(t('tip.title')) ?></h2><div class="tales tips"><?php $few = ['do', 'eat', 'canoe']; require __DIR__ . '/tips.php' ?></div>
  <p><a class="more" href="<?= e(page_url('area')) ?>"><?= e(t('river.more')) ?></a> <a class="more" href="<?= e(page_url('stories')) ?>"><?= e(t('stories.title')) ?></a></p></section>

<section class="how"><div class="wrap">
  <div><h2><?= e(t('home.how.title')) ?></h2>
  <ol><?php foreach (table_rows(t('home.how', price_vars()), 2) as [$a, $b]): ?><li><h3><?= e($a) ?></h3><p><?= e($b) ?></p></li><?php endforeach ?></ol><p><a class="more" href="<?= e(page_url('faq')) ?>"><?= e(t('home.faq.all')) ?></a></p></div>
  <?php if ($x = example_week()): ?><aside><h3><?= e(t('home.example')) ?></h3><p><?= e(t('home.example.t', ['week' => week_label($x['start'], $x['end'], true)])) ?></p><?= quote_html($x['quote']) ?>
  <a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a></aside><?php endif ?>
</div></section>

<section class="koert">
  <?= pic('ochtend', '', '100vw') ?>
  <div class="wrap"><div><h2><?= e(t('koert.title')) ?></h2><?= rich(t('koert.body')) ?><a class="more" href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></div></div>
</section>
