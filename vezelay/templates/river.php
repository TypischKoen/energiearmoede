<section class="river">
  <div class="wrap"><h2><?= e(t('river.title')) ?></h2><p><?= e(t('river.intro')) ?></p></div>
  <ol>
    <?php for ($i = 1; $i <= 7; $i++): ?><li<?= $i === 4 ? ' class="here"' : '' ?>><svg viewBox="0 0 100 60" preserveAspectRatio="none" aria-hidden="true"><path d="M-1 31.4L0 30C18 4 32 4 50 30S82 56 100 30L101 28.6"/></svg>
      <?= $i === 4 ? '<span class="stop nrs"><b>26</b><b>28</b></span>' : '<span class="stop dot"></span>' ?>
      <strong><?= e(t("river.$i")) ?></strong><span><?= e(t("river.$i.t")) ?></span></li><?php endfor ?>
  </ol>
  <?php $raft = sky()['cold']; // 's winters dreef hier hout, zomers varen er kano's ?><a class="boat" hidden href="<?= e($raft ? story_url(4) : tip_url('canoe')) ?>" aria-label="<?= e(t($raft ? 'story.4.head' : 'tip.canoe.head')) ?>"><svg viewBox="0 0 60 24" aria-hidden="true"><?= $raft ? '<g fill="#8a6a45" stroke="#4d3a24"><rect x="4" y="2" width="50" height="5" rx="2.5"/><rect x="7" y="7" width="50" height="5" rx="2.5"/><rect x="3" y="12" width="50" height="5" rx="2.5"/><rect x="6" y="17" width="50" height="5" rx="2.5"/></g><path d="M16 1v22M44 1v22" stroke="#d9c7a3" stroke-width="2"/>' : '<path d="M1 12C14 1 46 1 59 12C46 23 14 23 1 12Z" fill="#b3261e" stroke="#5b1511"/><path d="M10 12C20 6 40 6 50 12C40 18 20 18 10 12Z" fill="#3a1210"/><path d="M24 7v10M37 7v10" stroke="#d9c7a3" stroke-width="2.5"/>' ?></svg></a>
  <?php if ($page === 'home'): ?><div class="wrap"><a class="more" href="<?= e(page_url('area')) ?>"><?= e(t('river.more')) ?></a></div><?php endif ?>
</section>
