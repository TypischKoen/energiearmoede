<?php $alt = fn($l) => $page !== null ? page_url($page, $l) : (isset($b['token']) ? url("$l/b/{$b['token']}") : page_url('home', $l));
$photo = in_array($page, ['home', '26', '28', 'area', 'vezelay'], true);
$desc = ['26' => 'house.26.short', '28' => 'house.28.short', 'vezelay' => 'vez.intro', 'area' => 'area.intro', 'practical' => 'prac.intro'][$page ?? ''] ?? 'site.desc'; ?>
<!doctype html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ? "$title | " . t('site.name') : 'Vézelay, ' . t('site.name')) ?></title>
<meta name="description" content="<?= e(t($desc)) ?>">
<?php if (setting('live') !== '1' || $page === null): ?><meta name="robots" content="noindex"><?php endif ?>
<?php if ($page !== null): ?>
<link rel="canonical" href="<?= e(abs_url(lang() . '/' . SLUGS[lang()][$page])) ?>">
<?php foreach (LANGS as $l => $_): ?><link rel="alternate" hreflang="<?= $l ?>" href="<?= e(abs_url("$l/" . SLUGS[$l][$page])) ?>">
<?php endforeach ?>
<meta property="og:title" content="<?= e($title ?: t('hero.title')) ?>">
<meta property="og:image" content="<?= e(abs_url('assets/img/rivier-herfst-1800.webp')) ?>">
<?php endif ?>
<meta name="theme-color" content="#1F3A36">
<link rel="icon" href="<?= asset('img/icon.svg') ?>" type="image/svg+xml">
<link rel="preload" href="<?= e(url('assets/fonts/garamond.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('site.css') ?>">
<script src="<?= asset('site.js') ?>" defer></script>
</head>
<body class="p-<?= e($page ?? 'x') ?><?= $photo ? ' over' : '' ?>">
<a class="skip" href="#main"><?= e(t('nav.skip')) ?></a>
<header class="top">
  <a class="brand" href="<?= e(page_url('home')) ?>"><?= e(t('site.name')) ?></a>
  <details class="menu"><summary><?= e(t('nav.menu')) ?></summary>
  <nav>
    <?php foreach (['26' => house_name('26'), '28' => house_name('28'), 'vezelay' => t('nav.vezelay'), 'area' => t('nav.area'), 'practical' => t('nav.practical'), 'faq' => t('nav.faq'), 'contact' => t('nav.contact')] as $p => $n): ?>
    <a href="<?= e(page_url((string)$p)) ?>"<?= (string)$p === $page ? ' aria-current="page"' : '' ?>><?= e($n) ?></a>
    <?php endforeach ?>
    <a class="btn" href="<?= e(page_url('book')) ?>"<?= $page === 'book' ? ' aria-current="page"' : '' ?>><?= e(t('nav.book')) ?></a>
    <span class="langs"><?php foreach (LANGS as $l => $n): ?><a href="<?= e($alt($l)) ?>" lang="<?= $l ?>" hreflang="<?= $l ?>" aria-label="<?= e($n) ?>"<?= $l === lang() ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></span>
  </nav></details>
</header>
<main id="main"><?= $content ?></main>
<footer class="foot"><div class="wrap">
  <p class="addr">26 &amp; 28, Rue du Colombier<br>89450 Saint-Père<br>France</p>
  <p>Koert van der Velde<br><a href="tel:<?= e(preg_replace('/[^+\d]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a><br><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><?php if (setting('siret') !== ''): ?><br>SIRET <?= e(preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{5})$/', '$1 $2 $3 $4', setting('siret'))) ?><?php endif ?></p>
  <p><a href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a><br><a href="<?= e(page_url('faq')) ?>"><?= e(t('nav.faq')) ?></a><br><a href="<?= e(page_url('practical')) ?>"><?= e(t('nav.practical')) ?></a></p>
  <p><a href="<?= e(page_url('terms')) ?>"><?= e(t('footer.legal')) ?></a><br><a href="<?= e(page_url('privacy')) ?>"><?= e(t('footer.privacy')) ?></a></p>
</div></footer>
</body>
</html>
