<?php $story ??= null; $alt = fn($l) => $story ? (is_int($story) ? story_url($story, $l) : tip_url($story, $l)) : ($page !== null ? page_url($page, $l) : (isset($b['token']) ? url("$l/b/{$b['token']}") : page_url('home', $l)));
$photo = in_array($page, ['home', '26', '28', 'area', 'vezelay'], true);
$self = full($alt(lang())); $seo = $page !== null; $head = $seo ? seo_text($page, $story, 'title') : ''; $desc = ($seo ? seo_text($page, $story, 'desc') : '') ?: t('site.desc');
$og = full(url('assets/mail/' . ($story ? (is_int($story) ? STORY_PAGES[$story][0] : TIP_PAGES[$story][1]) : (OG_PHOTO[$page ?? ''] ?? 'rivier-herfst')) . '.jpg')); ?>
<!doctype html>
<html lang="<?= lang() ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($head ?: ($title ? "$title | " : '') . t('seo.name')) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<?php if (setting('live') !== '1' || $page === null): ?><meta name="robots" content="noindex"><?php endif ?>
<?php if ($page !== null): ?>
<link rel="canonical" href="<?= e($self) ?>">
<?php foreach (LANGS as $l => $_): ?><link rel="alternate" hreflang="<?= $l ?>" href="<?= e(full($alt($l))) ?>">
<?php endforeach ?><link rel="alternate" hreflang="x-default" href="<?= e($page === 'home' ? full(url('')) : full($alt('en'))) ?>">
<meta property="og:type" content="<?= is_int($story) ? 'article' : 'website' ?>">
<meta property="og:site_name" content="<?= e(t('seo.name')) ?>">
<meta property="og:url" content="<?= e($self) ?>">
<meta property="og:locale" content="<?= ['nl' => 'nl_NL', 'en' => 'en_GB', 'de' => 'de_DE', 'fr' => 'fr_FR'][lang()] ?>">
<meta property="og:title" content="<?= e($story ? t((is_int($story) ? 'story' : 'tip') . ".$story.head") : ($head ?: (string)$title)) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:image" content="<?= e($og) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php if (setting('google_verify') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('google_verify')) ?>"><?php endif ?>
<?= seo_data($page, $story, $self, $og, (string)$title) ?>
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
    <?php foreach (['26' => house_name('26'), '28' => house_name('28'), 'area' => t('nav.area'), 'practical' => t('nav.practical'), 'contact' => t('nav.contact')] as $p => $n): ?>
    <a href="<?= e(page_url((string)$p)) ?>"<?= (string)$p === $page ? ' aria-current="page"' : '' ?>><?= e($n) ?></a>
    <?php endforeach ?>
    <a class="btn" href="<?= e(page_url('book')) ?>"<?= $page === 'book' ? ' aria-current="page"' : '' ?>><?= e(t('nav.book')) ?></a>
    <span class="langs"><?php foreach (LANGS as $l => $n): ?><a href="<?= e($alt($l)) ?>" lang="<?= $l ?>" hreflang="<?= $l ?>" aria-label="<?= e($n) ?>"<?= $l === lang() ? ' aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach ?></span>
  </nav></details>
</header>
<main id="main"><?= $content ?></main>
<footer class="foot"><div class="wrap">
  <p class="addr">26 &amp; 28, Rue du Colombier<br>89450 Saint-Père<br>France<button class="x" type="button" aria-label="<?= e(t('sky.map')) ?>" data-map="<?= e(url('assets/mail/nb-schatkaart.jpg')) ?>" data-to="<?= e(story_url(3)) ?>" data-more="<?= e(t('story.3.head')) ?>">×</button><br><small><?= e(t('footer.what')) ?></small></p>
  <p>Koert van der Velde<br><a href="tel:<?= e(preg_replace('/[^+\d]/', '', setting('phone'))) ?>"><?= e(setting('phone')) ?></a><br><a href="mailto:<?= e(setting('email')) ?>"><?= e(setting('email')) ?></a><?php if (setting('siret') !== ''): ?><br>SIRET <?= e(preg_replace('/^(\d{3})(\d{3})(\d{3})(\d{5})$/', '$1 $2 $3 $4', setting('siret'))) ?><?php endif ?></p>
  <p><a href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a><br><a href="<?= e(page_url('vezelay')) ?>"><?= e(t('nav.vezelay')) ?></a><br><a href="<?= e(page_url('faq')) ?>"><?= e(t('nav.faq')) ?></a><br><a href="<?= e(page_url('practical')) ?>"><?= e(t('nav.practical')) ?></a><br><a href="<?= e(page_url('stories')) ?>"><?= e(t('stories.title')) ?></a></p>
  <p><a href="<?= e(page_url('terms')) ?>"><?= e(t('footer.legal')) ?></a><br><a href="<?= e(page_url('privacy')) ?>"><?= e(t('footer.privacy')) ?></a></p>
  <?php if ($page !== null): ?><p class="zon"><?= e(sky_line()) ?></p><?php endif ?>
</div></footer>
</body>
</html>
