<?php $s = $b['status']; $h = $b['house']; $own = in_array($b['source'], OWN, true); $got = received((int)$b['id']); $due = next_payment($b); $here = url(lang() . "/b/{$b['token']}"); $transfer = $due && transfer_pending((int)$b['id']); $busy = $transfer || ($back === '1' && $due && val("SELECT 1 FROM payments WHERE booking_id=? AND status='open'", [$b['id']])); $failed = $due && !$busy && ($back === '0' || ($back === '1' && val('SELECT status FROM payments WHERE booking_id=? ORDER BY id DESC LIMIT 1', [$b['id']]) === 'expired'));
$p = ['paydate' => $b['expires'] ? fmt_date(date('Y-m-d', (int)$b['expires'])) : '', 'hours' => setting('hold_hours'), 'iban' => setting('iban'), 'holder' => setting('iban_name'), 'ref' => booking_ref($b), 'amount' => $due ? money($due['cents']) : '', 'date' => $due && $due['by'] ? fmt_date($due['by']) : '']; ?>
<section class="wrap status s-<?= e($s) ?>">
  <?= plate($h, 'big') ?>
  <h1><?= e(t('status.title', ['house' => house_name($h)])) ?></h1>
  <p class="lead"><?= e(t("status.$s", $p)) ?></p>
  <?php if ($busy): ?><div class="paybox" role="status"><p><?= e(t($transfer ? 'pay.transfer' : 'pay.wait')) ?></p>
    <?php if ($transfer): ?><form method="post" action="<?= e($here) ?>"><button class="btn" name="do" value="pay"><?= e(t('pay.show')) ?></button> <button class="recalc" name="do" value="other"><?= e(t('pay.other')) ?></button></form><?php endif ?></div>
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
    <?php if ($due && stripe_on()): ?><button class="btn" name="do" value="sign_pay"><?= e(t('pay.sign_pay', $p)) ?></button><?php endif ?>
    <button class="<?= stripe_on() ? 'recalc' : 'btn' ?>" name="do" value="sign_bank"><?= e(t('pay.sign_bank')) ?></button>
    <?php if (stripe_on()): ?><p class="hint"><?= e(t(match (true) { !in_array('customer_balance', stripe_methods(), true) => 'pay.note', stripe_methods() === ['customer_balance'] => 'pay.note.only', default => 'pay.note.bank' })) ?></p><?php endif ?>
  </form>
  <?php elseif ($due && !$busy): ?>
  <div class="paybox"><h2><?= e(t('pay.title')) ?></h2>
    <?php if ($got > 0): ?><p><?= e(t('pay.got', ['amount' => money($got)])) ?></p><?php endif ?>
    <p class="amount"><?= e(t("pay.{$due['kind']}", $p)) ?></p>
    <?php if (stripe_on()): ?><form method="post" action="<?= e($here) ?>"><button class="btn" name="do" value="pay"><?= e(t('pay.button', $p)) ?></button></form><p class="hint"><?= e(t(match (true) { !in_array('customer_balance', stripe_methods(), true) => 'pay.note', stripe_methods() === ['customer_balance'] => 'pay.note.only', default => 'pay.note.bank' })) ?></p><?php endif ?>
    <?php if (setting('iban') !== ''): ?><p><?= e(t('pay.bank', $p)) ?></p><?php endif ?></div>
  <?php elseif ($s === 'paid' && $own && !$due): ?><p class="pay"><?= e(t('pay.done')) ?></p><?php endif ?>
  <?php if (in_array($s, ['requested', 'accepted', 'paid'], true)): ?>
  <?= quote_html(['lines' => json_decode($b['quote'], true), 'total' => (int)$b['total'], 'down' => (int)$b['down'], 'borg' => (int)$b['borg']]) ?>
  <?php if ($b['signed'] && $b['contract'] !== ''): ?><p><?= e(t('contract.signed', ['name' => $b['signed_name'], 'date' => fmt_date(date('Y-m-d', (int)$b['signed']))])) ?> <a href="<?= e("$here/contract") ?>"><?= e(t('contract.show')) ?></a></p><?php endif ?>
  <p class="hint"><?= e(t('status.keep')) ?></p>
  <?php endif ?>
  <?php if ($s === 'paid'): ?><div class="guide"><h2><?= e(t('guide.title')) ?></h2>
    <p>Rue du Colombier <?= e($h) ?>, 89450 Saint-Père<br>Koert: <?= e(setting('phone')) ?></p>
    <?php if (!fully_paid($b)): ?><p><strong><?= e(t('guide.later')) ?></strong></p><?php else: ?>
    <?php if (setting('key_info') !== ''): ?><h3><?= e(t('guide.key')) ?></h3><?= rich(setting('key_info')) ?><?php endif ?>
    <?php if (setting('wifi_name') !== ''): ?><h3><?= e(t('guide.wifi')) ?></h3><p><?= e(setting('wifi_name')) ?> / <?= e(setting('wifi_pass')) ?></p><?php endif; endif ?>
    <?= rich(t("guide.$h", price_vars())) . rich(t('guide.common', price_vars())) ?></div><?php endif ?>
  <p><a class="more" href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></p>
</section>
