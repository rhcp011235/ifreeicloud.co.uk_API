<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/config.php';
require_login();
$csrfToken = $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
session_write_close();
try {
    $keyNames = array_keys(load_api_keys());
} catch (RuntimeException $error) {
    $keyNames = [];
    $configError = $error->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find My Check</title>
    <link rel="stylesheet" href="app.css">
</head>
<body>
<main class="shell">
    <div class="masthead"><span class="brand-mark" aria-hidden="true"></span>Find My Check</div>
    <header class="heading">
        <h1>A little more clarity.</h1>
        <p class="subtitle">Check a device’s Find My status with just its IMEI or serial number.</p>
    </header>
    <section class="card">
        <form action="api2.php" method="post" id="check-form">
            <input type="hidden" name="csrf_token" value="<?= escape_html($csrfToken) ?>">
            <div class="field">
                <label for="api-key">Account</label>
                <select id="api-key" name="api-key" required>
                    <option value="">Choose an API key</option>
                    <?php foreach ($keyNames as $name): ?>
                    <option value="<?= escape_html($name) ?>"><?= escape_html($name) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="help" id="balance-info" role="status" aria-live="polite"><?= isset($configError) ? escape_html($configError) : 'Keys are ready. Loading balances…' ?></p>
            </div>
            <div class="field">
                <label for="imeis">IMEI or serial number</label>
                <textarea id="imeis" name="imeis" placeholder="Enter an IMEI or serial number" spellcheck="false" autocapitalize="characters" required></textarea>
                <p class="help">One identifier per device. For multiple devices, use a new line or comma.</p>
            </div>
            <label class="check-label">
                <input type="checkbox" name="include_model" value="1" checked>
                Include model information
            </label>
            <button type="submit" class="full-width" id="submit-button" <?= $keyNames === [] ? 'disabled' : '' ?>>Check Find My status</button>
            <p class="help" id="lookup-info" role="status" aria-live="polite">Checks use your selected account’s balance.</p>
        </form>
    </section>
    <p class="footer-note">Find My status is separate from carrier or SIM lock status.</p>
</main>
<script>
    const select = document.getElementById('api-key');
    const balanceInfo = document.getElementById('balance-info');
    const names = new Set(Array.from(select.options, option => option.value));
    let balances = new Map();
    function singleLine(value) {
        return value.replace(/\s*[\r\n]+\s*/g, ' · ');
    }
    function balanceLabel(value) {
        const available = value.match(/Available Balance:\s*(\$\s*-?[\d.,]+)/i);
        return available ? available[1] + ' available' : singleLine(value);
    }
    function updateSelectedBalance() {
        if (balances.has(select.value)) {
            balanceInfo.textContent = singleLine(balances.get(select.value));
        }
    }
    select.addEventListener('change', updateSelectedBalance);
    async function fetchBalances() {
        try {
            const response = await fetch('api2.php?action=get_balances', { cache: 'no-store' });
            const data = await response.json();
            if (!response.ok || !data.success) {
                throw new Error(data.error || 'Balances unavailable.');
            }
            balances = new Map(data.balances.map(row => [row.key, row.balance]));
            for (const option of select.options) {
                if (option.value && names.has(option.value) && balances.has(option.value)) {
                    option.textContent = option.value + ' — ' + balanceLabel(balances.get(option.value));
                }
            }
            balanceInfo.textContent = 'Balances updated. Choose an account to get started.';
            updateSelectedBalance();
        } catch (error) {
            balanceInfo.textContent = 'Balances unavailable. You can still select an account. ' + error.message;
        }
    }
    if (select.options.length > 1) fetchBalances();
    document.getElementById('check-form').addEventListener('submit', () => {
        const button = document.getElementById('submit-button');
        button.disabled = true;
        button.textContent = 'Checking…';
        document.getElementById('lookup-info').textContent = 'Waiting for the provider. Results may take a little while. Please keep this page open.';
    });
    window.addEventListener('pageshow', event => {
        const button = document.getElementById('submit-button');
        if (select.options.length > 1) button.disabled = false;
        button.textContent = 'Check Find My status';
        if (event.persisted) fetchBalances();
    });
</script>
</body>
</html>
