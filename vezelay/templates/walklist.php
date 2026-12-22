<ul><?php foreach (preg_split('/\R/', t('area.walks')) as $w): [$n, $d, $x, $u] = array_map('trim', explode('|', $w)) + ['', '', '', '']; if ($n === '') continue; ?>
    <li><h3><?php if (str_starts_with($u, 'https://')): ?><a href="<?= e($u) ?>" rel="noopener"><?= e($n) ?></a><?php else: echo e($n); endif ?></h3><span><?= e($d) ?></span><p><?= e($x) ?></p></li><?php endforeach ?></ul>
