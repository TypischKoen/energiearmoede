<?php
// Vaste klok: laat een cronjob elk kwartier "php cron.php" draaien.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/src/bootstrap.php';
set_setting('last_tick', (string)time());
foreach (['tick', 'nightly_backup'] as $f) try { $f(); } catch (Throwable $x) { error_log((string)$x); }
