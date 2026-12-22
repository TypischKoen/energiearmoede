<?php
declare(strict_types=1);

const STAY = 90 * 86400; // zo lang blijft een apparaat ingelogd
function cookie_opts(): array { return ['path' => url('beheer'), 'httponly' => true, 'samesite' => 'Lax', 'secure' => ($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https']; }
function session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('beheer'); session_set_cookie_params(cookie_opts());
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}
function logged_in(): bool {
    session(); if (($_SESSION['ok'] ?? '') !== '' && hash_equals(substr(setting('password'), -20), $_SESSION['ok'])) return true;
    $c = $_COOKIE['beheer_blijf'] ?? ''; if (!is_string($c) || !stay_ok($c)) return false;
    session_regenerate_id(true); $_SESSION['ok'] = substr(setting('password'), -20); return true;
}
/** In de database staat alleen een afdruk van de code. Het wachtwoord zit erin, dus een nieuw wachtwoord logt alle apparaten uit. */
function stay_hash(string $c): string { return hash('sha256', $c . setting('password')); }
function stay_ok(string $c): bool { return setting('password') !== '' && $c !== '' && (bool)val('SELECT 1 FROM logins WHERE hash=? AND until>?', [stay_hash($c), time()]); }
function stay_new(): string { $c = bin2hex(random_bytes(32)); q('DELETE FROM logins WHERE until<?', [time()]); q('INSERT INTO logins(hash,until) VALUES(?,?)', [stay_hash($c), time() + STAY]); return $c; }
function stay(): void { setcookie('beheer_blijf', stay_new(), cookie_opts() + ['expires' => time() + STAY]); }
function logout(): void {
    if (is_string($c = $_COOKIE['beheer_blijf'] ?? null)) q('DELETE FROM logins WHERE hash=?', [stay_hash($c)]);
    setcookie('beheer_blijf', '', cookie_opts() + ['expires' => 1]); $_SESSION = []; session_destroy();
}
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
