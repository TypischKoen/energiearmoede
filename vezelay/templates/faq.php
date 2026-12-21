<section class="wrap narrow"><h1><?= e(t('faq.title')) ?></h1>
<div class="faq"><?php foreach (rows('SELECT data FROM faq ORDER BY sort,id') as $r): $d = json_decode($r['data'], true); $x = ($d[lang()]['q'] ?? '') !== '' ? $d[lang()] : $d['nl']; ?>
<details><summary><?= e($x['q']) ?></summary><?= rich($x['a']) ?></details><?php endforeach ?></div>
<p><?= e(t('faq.more')) ?> <a href="<?= e(page_url('contact')) ?>"><?= e(t('koert.cta')) ?></a></p></section>
