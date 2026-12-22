<?php $s = $b['status']; $h = $b['house']; $own = in_array($b['source'], OWN, true); $got = received((int)$b['id']); $due = next_payment($b); $here = url(lang() . "/b/{$b['token']}"); $busy = $back === '1' && $due && val("SELECT 1 FROM payments WHERE booking_id=? AND status='open'", [$b['id']]); $failed = $due && !$busy && ($back === '0' || ($back === '1' && val('SELECT status FROM payments WHERE booking_id=? ORDER BY id DESC LIMIT 1', [$b['id']]) === 'expired'));
$p = ['methods' => implode(['nl' => ' of ', 'en' => ' or ', 'de' => ' oder ', 'fr' => ' ou '][lang()], array_map(fn($m) => PAY_METHODS[$m], stripe_methods())), 'paydate' => $b['expires'] ? fmt_date(date('Y-m-d', (int)$b['expires'])) : '', 'hours' => setting('hold_hours'), 'iban' => setting('iban') . (setting('bic') !== '' ? ' (BIC ' . setting('bic') . ')' : ''), 'holder' => setting('iban_name'), 'ref' => booking_ref($b), 'amount' => $due ? money($due['cents']) : '', 'date' => $due && $due['by'] ? fmt_date($due['by']) : '']; ?>
<?php $live = in_array($s, ['requested', 'accepted', 'paid'], true); $m = (int)substr($b['start'], 5, 2); $nights = (int)round((strtotime($b['start']) - strtotime(today())) / 86400); ?>
<section class="wrap status s-<?= e($s) ?><?= $live ? ' withpic' : '' ?>">
  <?php if ($live): ?><figure class="side"><?php if ($s === 'paid') echo pic($m < 3 || $m > 11 ? 'winter' : ($m < 6 ? 'lente' : ($m < 9 ? 'zomer' : 'rivier-herfst')), '', '(max-width:1000px) 100vw, 40vw', true); elseif ($f = photos($h)[0] ?? null) echo img($f['file'], $f['alt'], '(max-width:1000px) 100vw, 40vw', true, (int)$f['w'], (int)$f['h']) ?>
    <?php if ($s === 'paid' && $nights > 0): ?><figcaption><?= e(t('status.nights', ['n' => $nights])) ?></figcaption><?php endif ?></figure><?php endif ?>
  <?= plate($h, 'big') ?>
  <h1><?= e(t('status.title', ['house' => house_name($h)])) ?></h1>
  <p class="lead"><?= e(t("status.$s", $p)) ?></p>
  <?php if ($busy): ?><p class="pay" role="status"><?= e(t('pay.wait')) ?></p>
  <?php elseif ($failed): ?><p class="err" role="alert"><?= e(t('pay.fail')) ?></p><?php endif ?>
  <?php if (in_array($s, ['requested', 'accepted', 'paid'], true)): ?>
  <p><strong><?= e(fmt_date($b['start'])) ?> - <?= e(fmt_date($b['end'])) ?></strong><br><?= e(t('form.adults')) ?>: <?= (int)$b['adults'] ?>, <?= e(mb_strtolower(t('form.children'))) ?>: <?= (int)$b['children'] ?></p>
  <?php endif ?>
  <?php if ($s === 'accepted' && $b['contract'] !== '' && !$b['signed']): ?>
  <div class="contract prose" tabindex="0" role="region" aria-label="<?= e(t('contract.title')) ?>"><h2><?= e(t('contract.title')) ?></h2><?= rich($b['contract']) ?></div>
  <p><a class="more" href="<?= e("$here/contract") ?>"><?= e(t('contract.print')) ?></a></p>
  <form method="post" action="<?= e($here) ?>#akkoord" id="akkoord" class="sign"><input type="hidden" name="v" value="<?= e(md5($b['contract'])) ?>">
    <?php if ($err): ?><p class="err" role="alert"><?= e(t("err.$err")) ?></p><?php endif ?>
    <label><?= e(t('contract.name')) ?><input name="who" required maxlength="120" autocomplete="name" value="<?= e(is_string($_POST['who'] ?? null) ? $_POST['who'] : '') ?>"></label>
    <label class="check"><input type="checkbox" name="agree" value="1" required> <?= e(t('contract.agree')) ?></label>
    <?php $online = $due && stripe_on() ? '<button class="' . (lang() === 'nl' ? 'btn' : 'recalc') . '" name="do" value="sign_pay">' . e(t('pay.sign_pay', $p)) . '</button>' : ''; $bank = '<button class="' . ($online !== '' && lang() === 'nl' ? 'recalc' : 'btn') . '" name="do" value="sign_bank">' . e(t('pay.sign_bank')) . '</button>'; ?>
    <?= lang() === 'nl' ? "$online $bank" : "$bank $online" ?>
    <?php if ($online !== ''): ?><p class="hint"><?= e(t('pay.note', $p)) ?></p><?php endif ?>
  </form>
  <?php elseif ($due && !$busy): ?>
  <div class="paybox"><h2><?= e(t('pay.title')) ?></h2>
    <?php if ($got > 0): ?><p><?= e(t('pay.got', ['amount' => money($got)])) ?></p><?php endif ?>
    <p class="amount"><?= e(t("pay.{$due['kind']}", $p)) ?></p>
    <?php $bank = setting('iban') !== '' ? '<p>' . e(t('pay.bank', $p)) . '</p>' : ''; $online = stripe_on() ? '<form method="post" action="' . e($here) . '"><button class="' . (lang() === 'nl' ? 'btn' : 'recalc') . '" name="do" value="pay">' . e(t('pay.button', $p)) . '</button></form><p class="hint">' . e(t('pay.note', $p)) . '</p>' : '';  ?>
    <?= lang() === 'nl' ? $online . $bank : $bank . $online ?></div>
  <?php elseif ($s === 'paid' && $own && !$due): ?><p class="pay"><?= e(t('pay.done')) ?></p><?php endif ?>
  <?php if (in_array($s, ['requested', 'accepted', 'paid'], true)): ?>
  <?php if ($own): ?><?= quote_html(['lines' => json_decode($b['quote'], true), 'total' => (int)$b['total'], 'down' => (int)$b['down'], 'borg' => (int)$b['borg']]) ?><?php endif ?>
  <?php if ($b['signed'] && $b['contract'] !== ''): ?><p><?= e(t('contract.signed', ['name' => $b['signed_name'], 'date' => fmt_date(date('Y-m-d', (int)$b['signed']))])) ?> <a href="<?= e("$here/contract") ?>"><?= e(t('contract.show')) ?></a></p><?php endif ?>
  <p class="hint"><?= e(t('status.keep')) ?></p>
  <?php endif ?>
  <?php if ($s === 'paid'): ?><div class="guide"><h2><?= e(t('guide.title')) ?></h2>
    <p>Rue du Colombier <?= e($h) ?>, 89450 Saint-Père<br>Koert: <?= e(setting('phone')) ?></p>
    <?php if (!fully_paid($b)): ?><p><strong><?= e(t('guide.later')) ?></strong></p><?php elseif (key_visible($b)): ?>
    <?php if (setting('key_code') !== ''): ?><h3><?= e(t('guide.key')) ?></h3><?= rich(t('guide.key.how', ['code' => setting('key_code'), 'number' => $h])) ?>
    <?php foreach (key_photos() as $i => $_): ?><img class="kluis" src="<?= e("$here/sleutel-" . ($i + 1)) ?>" alt="<?= e(t('guide.key.photo')) ?>" width="1000" height="562" loading="lazy"><?php endforeach; endif ?>
    <?php if (setting('wifi_name') !== ''): ?><h3><?= e(t('guide.wifi')) ?></h3><p><?= nl2br(e(t('guide.wifi.how', ['name' => setting('wifi_name'), 'pass' => setting('wifi_pass')]))) ?></p><?php endif; endif ?>
    <?= rich(t("guide.$h", price_vars())) . rich(t('guide.common', price_vars())) ?></div><?php endif ?>
  <?php if ($s === 'paid' && $b['end'] > today()): $no = str_contains($b['auto'], ',nostory,'); ?><div id="verhalen"><h2><?= e(t('story.off.title')) ?></h2><p><?= e(t($no ? 'story.off.done' : 'story.off.text')) ?></p><?php if (!$no): ?><form method="post" action="<?= e($here) ?>"><button class="recalc" name="do" value="nostory"><?= e(t('story.off.btn')) ?></button></form><?php endif ?></div><?php endif ?>
  <p><a class="more" href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></p>
</section>
