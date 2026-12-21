<?php $s = $b['status']; $h = $b['house']; $p = ['hours' => setting('hold_hours'), 'down' => money((int)$b['down']), 'iban' => setting('iban'), 'holder' => setting('iban_name'), 'ref' => 'V' . $b['id']]; ?>
<section class="wrap status s-<?= e($s) ?>">
  <?= plate($h, 'big') ?>
  <h1><?= e(t('status.title', ['house' => house_name($h)])) ?></h1>
  <p class="lead"><?= e(t("status.$s", $p)) ?></p>
  <?php if ($s === 'accepted'): ?><p class="pay"><?= e(t('status.pay', $p)) ?></p><?php endif ?>
  <?php if (in_array($s, ['requested', 'accepted', 'paid'], true)): ?>
  <p><strong><?= e(fmt_date($b['start'])) ?> - <?= e(fmt_date($b['end'])) ?></strong><br><?= e(t('form.adults')) ?>: <?= $b['adults'] ?>, <?= e(mb_strtolower(t('form.children'))) ?>: <?= $b['children'] ?><br><?= e(t('form.times')) ?></p>
  <?= quote_html(['lines' => json_decode($b['quote'], true), 'total' => (int)$b['total'], 'down' => (int)$b['down'], 'borg' => (int)$b['borg']]) ?>
  <?php if ($s !== 'requested'): ?><h2><?= e(t('terms.cancel.title')) ?></h2><?= rich(t('terms.cancel')) ?><?php endif ?>
  <p class="hint"><?= e(t('status.keep')) ?></p>
  <?php endif ?>
  <?php if ($s === 'paid'): ?><div class="guide"><h2><?= e(t('guide.title')) ?></h2>
    <p>Rue du Colombier <?= e($h) ?>, 89450 Saint-Père<br>Koert: <?= e(setting('phone')) ?></p>
    <?php if (setting('key_info') !== ''): ?><h3><?= e(t('guide.key')) ?></h3><?= rich(setting('key_info')) ?><?php endif ?>
    <?php if (setting('wifi_name') !== ''): ?><h3><?= e(t('guide.wifi')) ?></h3><p><?= e(setting('wifi_name')) ?> / <?= e(setting('wifi_pass')) ?></p><?php endif ?>
    <?= rich(t("guide.$h")) . rich(t('guide.common')) ?></div><?php endif ?>
  <p><a class="more" href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></p>
</section>
