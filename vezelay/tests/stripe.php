<?php
// Nagebouwde Stripe voor de tests: php -S 127.0.0.1:8199 tests/stripe.php
$f = getenv('STRIPE_STATE'); $s = is_file($f) ? json_decode(file_get_contents($f), true) : ['n' => 0, 's' => [], 'r' => [], 'h' => 0];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $m = $_SERVER['REQUEST_METHOD']; header('Content-Type: application/json');
$out = function (array $x, int $code = 200) use (&$s, $f): never { file_put_contents($f, json_encode($s)); http_response_code($code); exit(json_encode($x)); };
if (preg_match('#^/betaal/(\w+)$#', $path, $x)) { // de betaalpagina zelf
    $s['s'][$x[1]] = ['status' => 'complete', 'payment_status' => 'paid', 'payment_intent' => "pi_$x[1]"] + $s['s'][$x[1]]; file_put_contents($f, json_encode($s)); header('Location: ' . $s['s'][$x[1]]['success_url']); exit; }
if (!str_starts_with($_SERVER['HTTP_AUTHORIZATION'] ?? '', 'Bearer sk_test_goed')) $out(['error' => ['message' => 'Invalid API Key provided']], 401);
if ($path === '/v1/checkout/sessions' && $m === 'POST') { $id = 'cs_' . ++$s['n'];
    $out($s['s'][$id] = ['id' => $id, 'status' => 'open', 'payment_status' => 'unpaid', 'amount_total' => (int)$_POST['line_items'][0]['price_data']['unit_amount'], 'currency' => $_POST['line_items'][0]['price_data']['currency'], 'url' => "http://{$_SERVER['HTTP_HOST']}/betaal/$id", 'payment_intent' => null, 'success_url' => $_POST['success_url']]); }
if ($path === '/v1/checkout/sessions') $out(['data' => []]);
if (preg_match('#^/v1/checkout/sessions/(\w+)(/expire)?$#', $path, $x)) { if (!isset($s['s'][$x[1]])) $out(['error' => ['message' => 'No such session']], 404); if (isset($x[2])) $s['s'][$x[1]]['status'] = 'expired'; $out($s['s'][$x[1]]); }
if ($path === '/v1/refunds') { $k = $_SERVER['HTTP_IDEMPOTENCY_KEY']; $s['r'][$k] ??= (int)$_POST['amount']; $out(['id' => "re_$k"]); }
if ($path === '/v1/webhook_endpoints') { $s['h']++; $out(['id' => 'we_1']); }
$out(['error' => ['message' => 'Onbekend pad']], 404);
