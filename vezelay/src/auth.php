<?php
declare(strict_types=1);

function session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    session_name('beheer');
    session_set_cookie_params(['path' => url('beheer'), 'httponly' => true, 'samesite' => 'Lax', 'secure' => $https]);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}
function logged_in(): bool { session(); return ($_SESSION['ok'] ?? '') !== '' && hash_equals(substr(setting('password'), -20), $_SESSION['ok']); }
function login(string $pw): bool {
    if (setting('password') === '' || !password_verify($pw, setting('password'))) return false;
    session_regenerate_id(true); $_SESSION['ok'] = substr(setting('password'), -20);
    return true;
}
function csrf(): string { return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">'; }
function check_csrf(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) { http_response_code(403); exit('Je sessie is verlopen. Ga terug, ververs de pagina en probeer het opnieuw.'); } }
/** Eenmalige code voor het instellen van het wachtwoord; alleen te lezen met toegang tot de bestanden. */
function setup_file(): string { return dirname(getenv('VEZELAY_DB') ?: ROOT . '/data/x') . '/instelcode.txt'; }
function setup_code(): string {
    if (!is_file(setup_file())) { file_put_contents(setup_file(), bin2hex(random_bytes(8))); chmod(setup_file(), 0600); }
    return trim((string)file_get_contents(setup_file()));
}
