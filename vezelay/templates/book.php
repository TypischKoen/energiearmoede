<?php $v = price_vars(); $ws = weeks(); $by = []; foreach ($ws as $w) $by[substr($w['start'], 0, 7)][] = $w;
$f = fn(string $k, $d = '') => e((string)($g[$k] ?? $d)); $num = function (string $k, int $min, int $max, int $d) use ($f, $g) { ?>
  <label><?= e(t("form.$k")) ?><input type="number" inputmode="numeric" name="<?= $k ?>" min="<?= $min ?>" max="<?= $max ?>" value="<?= $f($k, $d) ?>"></label><?php }; ?>
<section class="wrap book-top"><h1><?= e(t('book.title')) ?></h1><p class="lead"><?= e(t('book.intro', $v)) ?></p>
<p class="legend"><?php foreach (HOUSES as $h => $_): ?><span><?= plate((string)$h) ?> <?= e(house_name((string)$h)) ?></span><?php endforeach ?><span><?= plate('26', 'off') ?> <?= e(t('book.legend.taken')) ?></span></p>
<?php if (count($by) > 3): ?><nav class="jump" aria-label="<?= e(t('book.jump')) ?>"><?php foreach ($by as $m => $_): ?><a href="#m<?= $m ?>"><?= e(MONTHS_SHORT[lang()][(int)substr($m, 5) - 1] . (count($by) > 12 && substr($m, 5) === substr((string)array_key_first($by), 5) && $m !== array_key_first($by) ? ' ' . substr($m, 0, 4) : '')) ?></a><?php endforeach ?></nav><?php endif ?></section>
<?php if (!$ws): ?><p class="wrap"><?= e(t('book.none')) ?></p><?php endif ?>
<section class="year">
<?php foreach ($by as $m => $list): ?>
  <div class="month" id="m<?= $m ?>"><h2><?= e(month_name("$m-01")) ?> <small><?= substr($m, 0, 4) ?></small></h2><ul>
  <?php foreach ($list as $w): $wl = week_label($w['start'], $w['end']); ?><li><span class="d"><?= e($wl) ?></span><span class="p"><?= e(money((int)$w['cents'])) ?></span>
    <?php foreach ($w['free'] as $h => $ok): $h = (string)$h; $on = $h === $house && $w['start'] >= $from && $from !== '' && $w['start'] < add_days(valid_date($from) ? $from : '2000-01-01', 7 * min(4, $wk)); $p = ['house' => "$h " . house_name($h), 'week' => $wl, 'price' => money((int)$w['cents'])];
      if ($ok): ?><a class="plate<?= $on ? ' on' : '' ?>" href="<?= e(page_url('book') . "?house=$h&from={$w['start']}#aanvraag") ?>" aria-label="<?= e(t('book.pick', $p)) ?>"<?= $on ? ' aria-current="true"' : '' ?>><?= $h ?></a><?php else: ?><span class="plate off" role="img" aria-label="<?= e(t('book.taken', $p)) ?>"><?= $h ?></span><?php endif; endforeach ?></li><?php endforeach ?>
  </ul></div>
<?php endforeach ?>
</section>
<p class="wrap other-days"><?= e(t('book.other')) ?> <a href="<?= e(page_url('contact')) ?>"><?= e(t('book.ask')) ?></a></p>

<section class="request" id="aanvraag"<?= $from === '' && !$err ? ' hidden' : '' ?>>
  <form method="post" action="<?= e(page_url('book')) ?>#aanvraag" class="wrap two" data-quote="<?= e(url('api/v1/quote')) ?>" data-taken="<?= e(t('err.taken')) ?>">
    <div>
      <h2><?= e(t('form.title')) ?></h2>
      <p class="err" role="alert"<?= $err ? '' : ' hidden' ?>><?= $err ? e(t("err.$err")) : '' ?></p>
      <div class="grid">
        <label><?= e(t('form.house')) ?><select name="house"><?php foreach (HOUSES as $h => $_): ?><option value="<?= $h ?>"<?= (string)$h === $house ? ' selected' : '' ?>><?= $h ?>, <?= e(house_name((string)$h)) ?></option><?php endforeach ?></select></label>
        <label><?= e(t('form.from')) ?><select name="from"><?php foreach ($ws as $w): ?><option value="<?= $w['start'] ?>"<?= $w['start'] === $from ? ' selected' : '' ?>><?= e(fmt_date($w['start'])) ?></option><?php endforeach ?></select></label>
        <label><?= e(t('form.weeks')) ?><select name="weeks"><?php for ($i = 1; $i <= 4; $i++): ?><option<?= $i === $wk ? ' selected' : '' ?>><?= $i ?></option><?php endfor ?></select></label>
        <?php $num('adults', 1, 7, 2); $num('children', 0, 6, 0) ?>
      </div>
      <p class="hint"><?= e(t('form.times')) ?></p>
      <details class="linen"<?php foreach (['sheets_single', 'sheets_double', 'kitchen', 'towels'] as $k) if ((int)($g[$k] ?? 0)) { echo ' open'; break; } ?>><summary><?= e(t('form.linen')) ?></summary><p class="hint"><?= e(t('form.linen.t')) ?></p><div class="grid"><?php $num('sheets_single', 0, 5, 0); $num('sheets_double', 0, 2, 0); $num('kitchen', 0, 5, 0); $num('towels', 0, 7, 0) ?></div></details>
      <label class="check"><input type="checkbox" name="dog" value="1"<?= empty($g['dog']) ? '' : ' checked' ?>> <?= e(t('form.dog')) ?></label>
      <div class="grid wide">
        <label><?= e(t('form.name')) ?><input name="name" autocomplete="name" required maxlength="120" value="<?= $f('name') ?>"></label>
        <label><?= e(t('form.email')) ?><input type="email" name="email" autocomplete="email" required maxlength="120" value="<?= $f('email') ?>"></label>
        <label><?= e(t('form.phone')) ?><input type="tel" name="phone" autocomplete="tel" maxlength="40" value="<?= $f('phone') ?>"></label>
      </div>
      <label><?= e(t('form.message')) ?><textarea name="message" rows="4" maxlength="2000"><?= $f('message') ?></textarea></label>
      <label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
      <label class="check"><input type="checkbox" name="agree" value="1" required<?= empty($g['agree']) ? '' : ' checked' ?>> <?= e(t('form.agree')) ?></label>
      <p class="hint"><a href="<?= e(page_url('terms')) ?>" target="_blank" rel="noopener"><?= e(t('form.terms')) ?></a></p>
    </div>
    <aside><h2><?= e(t('quote.title')) ?></h2><div id="quote" aria-live="polite"><?= $quote && !isset($quote['error']) ? quote_html($quote) : '' ?></div>
      <button class="recalc" name="recalc" value="1" formnovalidate><?= e(t('form.recalc')) ?></button>
      <button class="btn"><?= e(t('form.send')) ?></button><p class="hint"><?= e(t('form.note')) ?></p></aside>
  </form>
</section>
<section class="wrap two extras"><div><h2><?= e(t('book.incl.title')) ?></h2><?= rich(t('book.incl', $v)) ?><p><?= e(t('book.solo', $v)) ?></p></div><div><h2><?= e(t('book.excl.title')) ?></h2><?= rich(t('book.excl', $v)) ?></div></section>
