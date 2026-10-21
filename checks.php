<?php
declare(strict_types=1);
require_once __DIR__ . '/IfreeClient.php';

function valid_imei(string $imei): bool
{
    if (!preg_match('/^[0-9]{15}$/D', $imei)) {
        return false;
    }
    $sum = 0;
    for ($i = 0; $i < 15; $i++) {
        $digit = (int) $imei[$i];
        if ($i % 2 === 1) {
            $digit *= 2;
            $digit = intdiv($digit, 10) + $digit % 10;
        }
        $sum += $digit;
    }
    return $sum % 10 === 0;
}

/** Validate the entire batch before making paid requests. */
function parse_identifiers(string $input): array
{
    $items = preg_split('/[\s,;]+/', strtoupper(trim($input)), -1, PREG_SPLIT_NO_EMPTY);
    $items = array_values(array_unique($items));
    if ($items === [] || count($items) > 100) {
        throw new InvalidArgumentException('Enter between 1 and 100 unique IMEIs or serial numbers.');
    }
    foreach ($items as $item) {
        if (ctype_digit($item)) {
            if (!valid_imei($item)) {
                throw new InvalidArgumentException('Invalid IMEI: ' . $item);
            }
        } elseif (!preg_match('/^[A-Z0-9]{8,12}$/D', $item) || !preg_match('/[A-Z]/', $item)) {
            throw new InvalidArgumentException('Invalid serial number: ' . $item);
        }
    }
    return $items;
}

function check_devices(IfreeClient $client, string $key, array $identifiers, bool $includeModel = false): array
{
    $results = [];
    foreach ($identifiers as $identifier) {
        try {
            $row = $client->findMy($key, $identifier);
        } catch (RuntimeException $error) {
            $results[] = ['identifier' => $identifier, 'fmi' => 'Unknown', 'error' => $error->getMessage()];
            continue;
        }
        if ($includeModel) {
            try {
                $row['model'] = $client->model($key, $identifier);
            } catch (RuntimeException $error) {
                // A model lookup must never discard a successful Find My result.
                $row['model_error'] = $error->getMessage();
            }
        }
        $results[] = $row;
    }
    return $results;
}
