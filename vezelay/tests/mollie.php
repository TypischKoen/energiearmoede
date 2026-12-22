<?php
// Nagebouwde Mollie voor de tests: MOLLIE_STATE=/tmp/m.json php -S 127.0.0.1:8199 tests/mollie.php
$f = getenv('MOLLIE_STATE'); $s = is_file($f) ? json_decode(file_get_contents($f), true) : ['n' => 0, 'p' => [], 'r' => [], 'wero' => false];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $m = $_SERVER['REQUEST_METHOD']; $in = json_decode((string)file_get_contents('php://input'), true) ?? []; $host = "http://{$_SERVER['HTTP_HOST']}"; header('Content-Type: application/json');
$out = function (array $x, int $code = 200) use (&$s, $f): never { file_put_contents($f, json_encode($s)); http_response_code($code); exit($code === 204 ? '' : json_encode($x)); };
if (preg_match('#^/(betaal|binnen|mislukt|wero|kies)/(\w*)$#', $path, $x)) { // wat de gast (of de bank) doet
    [, $do, $id] = $x; if ($do === 'wero') { $s['wero'] = true; $out([]); } if ($do === 'kies') { $s['kies'] = $id; $out([]); }
    $p = &$s['p'][$id];
    if ($do === 'betaal' && ($_GET['met'] ?? $s['kies'] ?? '') === 'banktransfer') { $p['method'] = 'banktransfer'; $p['_links'] = ['status' => ['href' => "$host/uitleg/$id"]]; }
    elseif ($do === 'mislukt') { $p['status'] = 'failed'; unset($p['isCancelable']); }
    else { $p['status'] = 'paid'; $p['method'] ??= 'ideal'; unset($p['isCancelable'], $p['_links']); }
    file_put_contents($f, json_encode($s)); header('Location: ' . $p['redirectUrl']); exit; }
if (($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer test_' . str_repeat('g', 30)) $out(['status' => 401, 'title' => 'Unauthorized Request', 'detail' => 'Missing authentication, or failed to authenticate'], 401);
$aan = array_merge(['ideal', 'creditcard', 'banktransfer'], $s['wero'] ? ['wero'] : []);
if ($path === '/v2/methods') $out(['_embedded' => ['methods' => array_map(fn($x) => ['id' => $x], $aan)]]);
if ($path === '/v2/payments' && $m === 'POST') {
    if (!preg_match('/^\d+\.\d\d$/', $in['amount']['value'] ?? '') || !in_array($in['locale'], ['nl_NL', 'en_GB', 'de_DE', 'fr_FR'], true) || !$in['method'] || array_diff($in['method'], $aan)) $out(['detail' => 'The payment method is not activated'], 422);
    $id = 'tr_' . ++$s['n']; $out($s['p'][$id] = ['id' => $id, 'status' => 'open', 'isCancelable' => false, 'amount' => $in['amount'], 'redirectUrl' => $in['redirectUrl'], 'method' => null, 'gevraagd' => $in['method'], 'webhook' => $in['webhookUrl'] ?? null, '_links' => ['checkout' => ['href' => "$host/betaal/$id"]]], 201); }
if (preg_match('#^/v2/payments/(\w+)(/refunds)?$#', $path, $x)) {
    if (!isset($s['p'][$x[1]])) $out(['detail' => 'No payment exists with token ' . $x[1]], 404); $p = &$s['p'][$x[1]];
    if (isset($x[2])) { $s['r'][$_SERVER['HTTP_IDEMPOTENCY_KEY']] ??= $in['amount']['value']; $out(['status' => 'pending'], 201); }
    if ($m === 'DELETE') { if ($p['method'] !== 'banktransfer' || $p['status'] !== 'open') $out(['detail' => 'The payment cannot be canceled'], 422); $p['status'] = 'canceled'; $out($p); }
    if ($p['method'] === 'banktransfer' && $p['status'] === 'open') $p['isCancelable'] = true;
    $out($p); }
$out(['detail' => 'Onbekend pad'], 404);
