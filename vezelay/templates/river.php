<section class="river">
  <div class="wrap"><h2><?= e(t('river.title')) ?></h2><p><?= e(t('river.intro')) ?></p></div>
  <ol>
    <?php for ($i = 1; $i <= 7; $i++): ?><li<?= $i === 4 ? ' class="here"' : '' ?>><svg viewBox="0 0 100 60" preserveAspectRatio="none" aria-hidden="true"><path d="M-1 31.4L0 30C18 4 32 4 50 30S82 56 100 30L101 28.6"/></svg>
      <?= $i === 4 ? '<span class="stop">' . plate('26') . plate('28') . '</span>' : '<span class="stop dot"></span>' ?>
      <strong><?= e(t("river.$i")) ?></strong><span><?= e(t("river.$i.t")) ?></span></li><?php endfor ?>
  </ol>
  <?php if ($page === 'home'): ?><div class="wrap"><a class="more" href="<?= e(page_url('area')) ?>"><?= e(t('river.more')) ?></a></div><?php endif ?>
</section>
