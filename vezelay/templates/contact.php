<section class="wrap two contact"><div><h1><?= e(t('contact.title')) ?></h1><p class="lead"><?= e(t('contact.body')) ?></p>
<p class="tel"><a href="tel:<?= e(preg_replace('/[^+\d]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a><br><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a></p>
<h2><?= e(t('contact.address')) ?></h2><p><?= plate('26') ?> <?= plate('28') ?></p><p>Rue du Colombier<br>89450 Saint-Père, France</p>
<p><a class="more" rel="noopener" href="https://www.openstreetmap.org/search?query=Rue%20du%20Colombier%2C%2089450%20Saint-P%C3%A8re"><?= e(t('contact.map')) ?></a></p></div>
<?php if ($done): ?><p class="ok" role="status"><?= e(t("contact.$done")) ?></p><?php else: ?>
<form method="post"><?php if ($err): ?><p class="err" role="alert"><?= e(t("err.$err")) ?></p><?php endif ?>
<label><?= e(t('form.name')) ?><input name="name" required autocomplete="name" value="<?= e($g['name'] ?? '') ?>"></label>
<label><?= e(t('form.email')) ?><input type="email" name="email" required autocomplete="email" value="<?= e($g['email'] ?? '') ?>"></label>
<label><?= e(preg_replace('/\s*\(.*\)/', '', t('form.message'))) ?><textarea name="message" rows="7" required><?= e($g['message'] ?? '') ?></textarea></label>
<label class="hp" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label>
<button class="btn"><?= e(t('contact.send')) ?></button></form><?php endif ?></section>
