<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/checks.php';

$json = ($_GET['action'] ?? '') === 'get_balances' || ($_GET['format'] ?? '') === 'json';
require_login($json);
$csrf = $_SESSION['csrf_token'] ?? '';
// Release the session lock before waiting on the provider.
session_write_close();

try {
    $keys = load_api_keys();
    $client = new IfreeClient();
    if (($_GET['action'] ?? '') === 'get_balances') {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode(['success' => true, 'balances' => $client->balances($keys)]);
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Location: index2.php');
        exit;
    }
    if (!is_string($_POST['csrf_token'] ?? null) || $csrf === ''
        || !hash_equals($csrf, $_POST['csrf_token'])) {
        http_response_code(403);
        throw new InvalidArgumentException('Your form expired. Return to the form and try again.');
    }
    $selectedKey = $_POST['api-key'] ?? null;
    if (!is_string($selectedKey) || !isset($keys[$selectedKey])) {
        throw new InvalidArgumentException('Select a configured API key.');
    }
    if (!is_string($_POST['imeis'] ?? null)) {
        throw new InvalidArgumentException('Enter an IMEI or serial number.');
    }
    $identifiers = parse_identifiers($_POST['imeis']);
    $start = microtime(true);
    $results = check_devices($client, $keys[$selectedKey], $identifiers, ($_POST['include_model'] ?? '') === '1');
    try {
        $balance = $client->balance($keys[$selectedKey]);
    } catch (RuntimeException $error) {
        $balance = 'Unavailable: ' . $error->getMessage();
    }
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode([
            'success' => true, 'results' => $results, 'balance' => $balance,
            'seconds' => round(microtime(true) - $start, 3),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        require __DIR__ . '/results.php';
    }
} catch (Throwable $error) {
    if (http_response_code() < 400) {
        http_response_code($error instanceof InvalidArgumentException ? 400 : 502);
    }
    $message = $error instanceof InvalidArgumentException || $error instanceof RuntimeException
        ? $error->getMessage() : 'Unable to process the request.';
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => $message]);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Find My check</title><link rel="stylesheet" href="app.css"><main class="shell"><section class="card"><h1>Unable to check.</h1><p class="error">'
            . escape_html($message) . '</p><a href="index2.php">Return to the form &rarr;</a></section></main></html>';
    }
}
