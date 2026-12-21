<?php
// Voor hosts die een php-bestand als cronjob draaien: php cron.php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/src/bootstrap.php';
sync_all(120); expire_requests();
