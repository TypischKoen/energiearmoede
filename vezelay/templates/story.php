<article class="tale">
  <header class="wrap phead"><p><a class="more" href="<?= e(page_url('stories')) ?>"><?= e(t('stories.title')) ?></a></p><h1><?= kop(t("story.$story.head")) ?></h1></header>
  <div class="wrap opening"><?= story_photo(STORY_PAGES[$story][0], t("story.$story.head"), true) ?></div>
  <div class="wrap prose"><?= story_html($story) ?><p class="by"><?= e(t('stories.by')) ?></p></div>
</article>
<section class="wrap stay"><h2><?= e(t('stories.stay')) ?></h2><p><?= e(t('stories.stay.t')) ?></p><p><a class="btn" href="<?= e(page_url('book')) ?>"><?= e(t('nav.book')) ?></a></p></section>
<section class="wrap"><h2><?= e(t('stories.more')) ?></h2><div class="tales"><?php require __DIR__ . '/tales.php' ?></div></section>
