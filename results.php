<?php
// Rendered only by api2.php after authentication and request handling.
if (!isset($results, $balance, $selectedKey)) {
    http_response_code(404);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find My results</title>
    <link rel="stylesheet" href="app.css">
</head>
<body>
<main class="shell">
    <div class="masthead"><span class="brand-mark" aria-hidden="true"></span>Find My Check</div>
    <header class="heading">
        <h1>Find My results.</h1>
        <p class="subtitle">A clear view of each device’s Find My status.</p>
    </header>
    <div class="toolbar">
        <p class="help"><?= count($results) ?> <?= count($results) === 1 ? 'device' : 'devices' ?> checked</p>
        <a href="index2.php">Check another device &rarr;</a>
    </div>
    <?php foreach ($results as $row): ?>
    <article class="card">
        <div class="result-top">
            <div>
                <p class="section-label">Device</p>
                <h2><?= escape_html($row['model'] ?? 'Find My status') ?></h2>
                <p class="identifier"><?= ctype_digit($row['identifier']) ? 'IMEI' : 'Serial' ?> &middot; <?= escape_html($row['identifier']) ?></p>
            </div>
            <span class="badge <?= strtolower($row['fmi']) ?>">Find My <?= escape_html($row['fmi']) ?></span>
        </div>
        <?php if (isset($row['error'])): ?>
            <p class="error"><?= escape_html($row['error']) ?></p>
        <?php else: ?>
            <p class="details"><?= escape_html($row['details']) ?></p>
        <?php endif; ?>
        <?php if (isset($row['model_error'])): ?><p class="help">Model unavailable: <?= escape_html($row['model_error']) ?></p><?php endif; ?>
    </article>
    <?php endforeach; ?>
    <section class="card">
        <p class="section-label">Account balance &middot; <?= escape_html($selectedKey) ?></p>
        <p class="balance-text"><?= escape_html($balance) ?></p>
    </section>
    <p class="footer-note">Find My status is separate from carrier or SIM lock status.</p>
</main>
</body>
</html>
