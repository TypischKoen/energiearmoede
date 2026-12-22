<section class="river">
  <div class="wrap"><h2><?= e(t('river.title')) ?></h2><p><?= e(t('river.intro')) ?></p></div>
  <ol>
    <?php for ($i = 1; $i <= 7; $i++): ?><li<?= $i === 4 ? ' class="here"' : '' ?>><svg viewBox="0 0 100 60" preserveAspectRatio="none" aria-hidden="true"><path d="M-1 31.4L0 30C18 4 32 4 50 30S82 56 100 30L101 28.6"/></svg>
      <?= $i === 4 ? '<span class="stop nrs"><b>26</b><b>28</b></span>' : '<span class="stop dot"></span>' ?>
      <strong><?= e(t("river.$i")) ?></strong><span><?= e(t("river.$i.t")) ?></span></li><?php endfor ?>
  </ol>
  <a class="boat" hidden href="<?= e(tip_url('canoe')) ?>" aria-label="<?= e(t('tip.canoe.head')) ?>"><svg viewBox="0 0 60 24" aria-hidden="true"><path d="M1 12C14 1 46 1 59 12C46 23 14 23 1 12Z" fill="#b3261e" stroke="#5b1511"/><path d="M10 12C20 6 40 6 50 12C40 18 20 18 10 12Z" fill="#3a1210"/><path d="M24 7v10M37 7v10" stroke="#d9c7a3" stroke-width="2.5"/></svg></a>
</section>
