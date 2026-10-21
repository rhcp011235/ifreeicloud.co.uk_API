<?php
declare(strict_types=1);

final class IfreeClient
{
    private CurlHandle $curl;

    public function __construct()
    {
        $this->curl = curl_init('https://api.ifreeicloud.co.uk');
        curl_setopt_array($this->curl, self::options());
    }

    private static function options(): array
    {
        return [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
    }

    /** No automatic retry: a failed connection may still have incurred a charge. */
    private function request(string $key, array $fields): array
    {
        curl_setopt($this->curl, CURLOPT_POSTFIELDS, ['key' => $key] + $fields);
        $body = curl_exec($this->curl);
        $http = (int) curl_getinfo($this->curl, CURLINFO_HTTP_CODE);
        return self::decode($body, $http, curl_errno($this->curl), $key);
    }

    private static function decode(string|false $body, int $http, int $curlError, string $key): array
    {
        if ($body === false) {
            throw new RuntimeException('Provider connection failed (cURL ' . $curlError . '); not retried.');
        }
        if ($http !== 200) {
            throw new RuntimeException('Provider returned HTTP ' . $http . '; not retried.');
        }
        try {
            $data = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $error) {
            throw new RuntimeException('Provider returned invalid JSON.');
        }
        if (!is_array($data) || ($data['success'] ?? null) !== true) {
            $message = is_array($data) ? ($data['error'] ?? 'Unsuccessful response') : 'Invalid response';
            if (!is_string($message)) {
                $message = 'Unsuccessful response';
            }
            throw new RuntimeException('Provider: ' . self::plainText(str_replace($key, '[REDACTED]', $message)));
        }
        return $data;
    }

    public static function plainText(string $html): string
    {
        $html = preg_replace('~<br\s*/?>|</(?:p|div)>~i', "\n", $html);
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function parseFindMy(array $data): array
    {
        $object = is_array($data['object'] ?? null) ? $data['object'] : [];
        $details = self::plainText(is_string($data['response'] ?? null) ? $data['response'] : '');
        $status = 'Unknown';
        foreach (['fmiOn', 'fmiON'] as $field) {
            if (!array_key_exists($field, $object)) {
                continue;
            }
            $value = $object[$field];
            if (in_array($value, [true, 1, '1', 'true', 'ON'], true)) {
                $status = 'ON';
                break;
            }
            if (in_array($value, [false, 0, '0', 'false', 'OFF'], true)) {
                $status = 'OFF';
                break;
            }
        }
        if ($status === 'Unknown' && preg_match('/Find My(?: iPhone)?\s*:\s*(ON|OFF)\b/i', $details, $match)) {
            $status = strtoupper($match[1]);
        }
        return [
            'fmi' => $status,
            'details' => $details,
            'cost' => is_numeric($data['cost'] ?? null) ? (float) $data['cost'] : null,
        ];
    }

    public function findMy(string $key, string $identifier): array
    {
        return ['identifier' => $identifier] + self::parseFindMy(
            $this->request($key, ['service' => 4, 'imei' => $identifier])
        );
    }

    public function model(string $key, string $identifier): ?string
    {
        $result = $this->request($key, ['service' => 0, 'imei' => $identifier]);
        $model = $result['object']['model'] ?? null;
        return is_string($model) && $model !== '' ? self::plainText($model) : null;
    }

    public function balance(string $key): string
    {
        $result = $this->request($key, ['accountinfo' => 'balance']);
        if (!is_string($result['response'] ?? null)) {
            throw new RuntimeException('Provider balance response was missing.');
        }
        return self::plainText($result['response']);
    }

    /** Fetch four unique balances at a time; preserve aliases in the output. */
    public function balances(array $keys): array
    {
        $cache = [];
        $multi = curl_multi_init();
        foreach (array_chunk(array_values(array_unique($keys)), 4) as $batch) {
            $handles = [];
            foreach ($batch as $key) {
                $handle = curl_init('https://api.ifreeicloud.co.uk');
                curl_setopt_array($handle, self::options());
                curl_setopt($handle, CURLOPT_TIMEOUT, 15);
                curl_setopt($handle, CURLOPT_POSTFIELDS, ['key' => $key, 'accountinfo' => 'balance']);
                curl_multi_add_handle($multi, $handle);
                $handles[] = [$key, $handle];
            }
            do {
                $status = curl_multi_exec($multi, $running);
                if ($status !== CURLM_OK) {
                    foreach ($handles as [$key, $handle]) {
                        curl_multi_remove_handle($multi, $handle);
                    }
                    throw new RuntimeException('Unable to fetch balances.');
                }
                if ($running > 0 && curl_multi_select($multi, 0.25) === -1) {
                    usleep(1000);
                }
            } while ($running > 0);
            foreach ($handles as [$key, $handle]) {
                try {
                    $errno = curl_errno($handle);
                    $data = self::decode(
                        $errno === 0 ? curl_multi_getcontent($handle) : false,
                        (int) curl_getinfo($handle, CURLINFO_HTTP_CODE), $errno, $key
                    );
                    if (!is_string($data['response'] ?? null)) {
                        throw new RuntimeException('Provider balance response was missing.');
                    }
                    $cache[$key] = self::plainText($data['response']);
                } catch (RuntimeException $error) {
                    $cache[$key] = 'Error: ' . $error->getMessage();
                } finally {
                    curl_multi_remove_handle($multi, $handle);
                }
            }
        }
        $balances = [];
        foreach ($keys as $name => $key) {
            $balances[] = ['key' => $name, 'balance' => $cache[$key]];
        }
        return $balances;
    }
}
