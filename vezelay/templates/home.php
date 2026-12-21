<?php $ws = weeks(); $free = array_filter($ws, fn($w) => in_array(true, $w['free'], true)); ?>
<section class="hero">
  <?= img('assets/img/hero', t('hero.title'), '100vw', true, 1800, 1162) ?>
  <div class="sign">
    <h1><?= e(t('hero.title')) ?></h1>
    <p><?= e(t('hero.sub')) ?></p>
    <?php if ($free): ?>
    <form action="<?= e(page_url('book')) ?>#aanvraag" method="get">
      <fieldset class="pick"><legend><?= e(t('hero.house')) ?></legend>
        <?php foreach (HOUSES as $h => $_): ?><label><input type="radio" name="house" value="<?= $h ?>"<?= $h == 26 ? ' checked' : '' ?>><span><b><?= $h ?></b> <?= e(house_name((string)$h)) ?></span></label><?php endforeach ?>
      </fieldset>
      <label class="wk"><?= e(t('hero.week')) ?>
        <select name="from"><?php foreach ($free as $w): ?><option value="<?= $w['start'] ?>" data-free="<?= implode(' ', array_keys(array_filter($w['free']))) ?>"><?= e(week_label($w['start'], $w['end']) . ' ' . substr($w['start'], 0, 4) . ', ' . money((int)$w['cents'])) ?></option><?php endforeach ?></select></label>
      <button class="btn"><?= e(t('hero.go')) ?></button>
    </form>
    <?php endif ?>
  </div>
</section>

<?php foreach (HOUSES as $h => $_): $h = (string)$h; $ph = photos($h); ?>
<section class="home-house h<?= $h ?>">
  <div class="pics"><?php foreach (array_slice($ph, 0, 2) as $p) echo img($p['file'], $p['alt'], '(max-width:800px) 100vw, 55vw', false, (int)$p['w'], (int)$p['h']) ?><?= plate($h, 'big') ?></div>
  <div class="txt">
    <h2><?= e(house_name($h)) ?></h2>
    <p><?= e(t("house.$h.short")) ?></p>
    <a class="more" href="<?= e(page_url($h)) ?>"><?= e(t('house.more', ['house' => house_name($h)])) ?></a>
  </div>
</section>
<?php endforeach ?>

<section class="cmp wrap">
  <h2><?= e(t('cmp.title')) ?></h2>
  <p><?= e(t('cmp.intro')) ?></p>
  <table>
    <thead><tr><td></td><?php foreach (HOUSES as $h => $_): ?><th scope="col"><?= plate((string)$h) ?> <?= e(house_name((string)$h)) ?></th><?php endforeach ?></tr></thead>
    <tbody><?php foreach (['out', 'sleep', 'fun', 'car', 'best'] as $k): ?><tr><th scope="row"><?= e(t("cmp.$k")) ?></th><td><?= e(t("cmp.$k.26")) ?></td><td><?= e(t("cmp.$k.28")) ?></td></tr><?php endforeach ?></tbody>
  </table>
</section>

<?php require __DIR__ . '/river.php' ?>

<?php $rv = rows('SELECT * FROM reviews WHERE visible=1 ORDER BY sort,id LIMIT 5'); if ($rv): ?>
<section class="reviews wrap">
  <h2><?= e(t('reviews.title')) ?></h2>
  <div class="cols"><?php foreach ($rv as $r): ?><figure><blockquote<?= lang() !== 'nl' ? ' lang="nl"' : '' ?>><?= e($r['body']) ?></blockquote><figcaption><?= e($r['name']) ?>, <?= e(month_name($r['date']) . ' ' . substr($r['date'], 0, 4)) ?></figcaption></figure><?php endforeach ?></div>
  <p class="src"><?= e(t('reviews.src')) ?>. <a href="https://search.google.com/local/reviews?placeid=ChIJWRNbzjMf7kcRgVVFkwyI38M" rel="noopener"><?= e(t('reviews.all')) ?></a></p>
</section>
<?php endif ?>

<section class="koert">
  <?= img('assets/img/o-klaprozen', 'Vézelay', '(max-width:800px) 100vw, 50vw', false, 1280, 920) ?>
  <div><h2><?= e(t('koert.title')) ?></h2><?= rich(t('koert.body')) ?><a class="more" href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></div>
</section>
