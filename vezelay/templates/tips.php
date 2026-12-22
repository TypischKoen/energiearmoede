<?php $ks = $few ?? array_keys(TIP_PAGES); // op een tipspagina de vier die erop volgen, anders alles
if (isset(TIP_PAGES[$story ?? ''])) { $i = array_search($story, $ks, true); $ks = array_slice([...array_slice($ks, $i + 1), ...array_slice($ks, 0, $i)], 0, 4); }
foreach ($ks as $n): ?><a href="<?= e(tip_url($n)) ?>"><?= pic(TIP_PAGES[$n][0], '', '(max-width:700px) 100vw, 25vw') ?><h3><?= kop(t("tip.$n.head")) ?></h3></a><?php endforeach ?>
