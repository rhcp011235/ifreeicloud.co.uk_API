<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/checks.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$options = getopt('', ['imei:', 'sn:', 'key:', 'model', 'balance']);
try {
    $keys = load_api_keys();
    $name = $options['key'] ?? array_key_first($keys);
    if (!is_string($name) || !isset($keys[$name])) {
        throw new InvalidArgumentException('Select a configured API key name, such as API_KEY_1.');
    }
    $client = new IfreeClient();
    if (isset($options['balance'])) {
        $output = ['key' => $name, 'balance' => $client->balance($keys[$name])];
    } else {
        $imei = $options['imei'] ?? null;
        $serial = $options['sn'] ?? null;
        if (($imei === null) === ($serial === null) || !is_string($imei ?? $serial)) {
            throw new InvalidArgumentException('Use --imei=IMEI or --sn=SERIAL, with optional --key=API_KEY_1 and --model.');
        }
        $identifiers = parse_identifiers($imei ?? $serial);
        $start = microtime(true);
        $output = [
            'key' => $name,
            'results' => check_devices($client, $keys[$name], $identifiers, isset($options['model'])),
            'seconds' => round(microtime(true) - $start, 3),
        ];
    }
    echo json_encode($output, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
    foreach ($output['results'] ?? [] as $row) {
        if (isset($row['error']) || $row['fmi'] === 'Unknown') {
            exit(1);
        }
    }
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
