<?php
declare(strict_types=1);

/** Load named credentials without copying secrets into global environment arrays. */
function load_api_keys(string $path = __DIR__ . '/.env'): array
{
    $values = [];
    if (is_file($path)) {
        foreach (file($path, FILE_IGNORE_NEW_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                throw new RuntimeException('Invalid .env entry; expected NAME=value.');
            }
            [$name, $value] = array_map('trim', explode('=', $line, 2));
            if (!preg_match('/^API_KEY(?:_[1-9][0-9]*)?$/D', $name)) {
                continue;
            }
            if (strlen($value) >= 2 && in_array($value[0], ['"', "'"], true)
                && substr($value, -1) === $value[0]) {
                $value = substr($value, 1, -1);
            }
            $values[$name] = $value;
        }
    }
    foreach (getenv() as $name => $value) {
        if (preg_match('/^API_KEY(?:_[1-9][0-9]*)?$/D', $name)) {
            $values[$name] = $value;
        }
    }
    $values = array_filter($values, fn(string $value): bool => trim($value) !== '');
    uksort($values, 'strnatcmp');
    if ($values === []) {
        throw new RuntimeException('Configure API_KEY or API_KEY_1 in .env or the environment.');
    }
    return $values;
}
