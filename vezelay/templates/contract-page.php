<section class="wrap narrow prose contract-page"><p class="noprint"><button class="btn" type="button" data-print hidden><?= e(t('contract.print')) ?></button> <a class="more" href="<?= e(url(lang() . "/b/{$b['token']}")) ?>"><?= e(t('status.title', ['house' => house_name($b['house'])])) ?></a></p>
<h1><?= e(t('contract.title')) ?></h1><?= rich($b['contract']) ?>
<?php if ($b['signed']): ?><p class="signed"><?= e(t('contract.signed', ['name' => $b['signed_name'], 'date' => fmt_date(date('Y-m-d', (int)$b['signed'])) . date(' H:i', (int)$b['signed'])])) ?></p><?php endif ?></section>
