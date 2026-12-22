<?php
// Nagebouwde Stripe voor de tests: STRIPE_STATE=/tmp/s.json php -S 127.0.0.1:8199 tests/stripe.php
$f = getenv('STRIPE_STATE'); $s = is_file($f) ? json_decode(file_get_contents($f), true) : ['n' => 0, 's' => [], 'pi' => [], 'c' => [], 'r' => [], 'h' => 0, 'aan' => ['card', 'bancontact'], 'kies' => 'ideal'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH); $m = $_SERVER['REQUEST_METHOD']; $host = "http://{$_SERVER['HTTP_HOST']}"; header('Content-Type: application/json');
$out = function (array $x, int $code = 200) use (&$s, $f): never { file_put_contents($f, json_encode($s)); http_response_code($code); exit(json_encode($x)); };
$no = fn(string $t, int $code = 400) => $out(['error' => ['message' => $t]], $code);
if (preg_match('#^/(betaal|binnen|aan|kies)/(\w*)$#', $path, $x)) { // wat de gast, de bank of Koert doet
    [, $do, $id] = $x; if ($do === 'aan') { $s['aan'][] = $id; $out([]); } if ($do === 'kies') { $s['kies'] = $id; $out([]); }
    $c = &$s['s'][$id]; $pi = "pi_$id"; $met = $_GET['met'] ?? $s['kies'];
    if ($do === 'betaal') { if ($c['status'] !== 'open') $no('This page has expired'); $c['status'] = 'complete'; $c['payment_intent'] = $pi; $s['pi'][$pi] = ['id' => $pi, 'status' => 'succeeded', 'amount' => $c['amount_total'], 'next_action' => null, 'payment_method' => ['type' => $met]];
if ($met !== 'traag') $c['payment_status'] = 'paid'; }
    if ($do === 'binnen') { $c['payment_status'] = 'paid'; $s['pi'][$pi] = ['status' => 'succeeded', 'next_action' => null] + $s['pi'][$pi]; }
    file_put_contents($f, json_encode($s)); header('Location: ' . $c['success_url']); exit; }
if (!str_starts_with($_SERVER['HTTP_AUTHORIZATION'] ?? '', 'Bearer sk_test_goed') && ($_SERVER['HTTP_AUTHORIZATION'] ?? '') !== 'Bearer sk_live_goed') $no('Invalid API Key provided', 401);
if ($path === '/v1/payment_method_configurations/pmc_1' && $m === 'POST') { foreach ($_POST as $k => $v) if ($v['display_preference']['preference'] === 'on') $s['aan'][] = $k; $out(['id' => 'pmc_1']); }
if ($path === '/v1/payment_method_configurations') { $a = ['id' => 'pmc_1', 'is_default' => true, 'active' => true, 'application' => null]; foreach (['card', 'ideal', 'wero', 'bancontact'] as $k) $a[$k] = ['available' => in_array($k, $s['aan'], true)]; $out(['data' => [['is_default' => false, 'active' => true, 'application' => null, 'wero' => ['available' => true]], $a]]); }
if ($path === '/v1/checkout/sessions' && $m === 'POST') { if (isset($_POST['payment_method_types'])) $no('payment_method_types is no longer supported'); $t = $_POST['allowed_payment_method_types'] ?? [];
    if (!$t || array_diff($t, $s['aan'])) $no('The payment method type provided is invalid.');
    $id = 'cs_' . ++$s['n'];
    $out($s['s'][$id] = ['id' => $id, 'status' => 'open', 'payment_status' => 'unpaid', 'mail' => $_POST['customer_email'], 'types' => $t, 'amount_total' => (int)$_POST['line_items'][0]['price_data']['unit_amount'], 'currency' => $_POST['line_items'][0]['price_data']['currency'], 'url' => "$host/betaal/$id", 'payment_intent' => null, 'success_url' => $_POST['success_url']]); }
if (preg_match('#^/v1/checkout/sessions/(\w+)(/expire)?$#', $path, $x)) { if (!isset($s['s'][$x[1]])) $no('No such session', 404); if (isset($x[2])) { if ($s['s'][$x[1]]['status'] !== 'open') $no('Only open sessions can be expired'); $s['s'][$x[1]]['status'] = 'expired'; } $out($s['s'][$x[1]]); }
if ($path === '/v1/refunds') { $k = $_SERVER['HTTP_IDEMPOTENCY_KEY']; $s['r'][$k] ??= (int)$_POST['amount']; $out(['id' => "re_$k"]); }
if ($path === '/v1/webhook_endpoints') { $s['h']++; $out(['id' => 'we_1']); }
$no('Onbekend pad', 404);
