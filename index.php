<?php
declare(strict_types=1);
session_start();
$db = new PDO('sqlite:' . __DIR__ . '/users.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->exec('CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY, username TEXT UNIQUE, password TEXT)');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    if (is_string($username) && is_string($password)) {
        $stmt = $db->prepare('SELECT username, password FROM users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = $user['username'];
            unset($_SESSION['csrf_token']);
            header('Location: index2.php');
            exit;
        }
    }
    $error = 'Invalid username or password';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign in · Find My Check</title>
    <link rel="stylesheet" href="app.css">
</head>
<body>
<main class="shell login-shell">
    <div class="masthead"><span class="brand-mark" aria-hidden="true"></span>Find My Check</div>
    <header class="heading">
        <h1>Welcome back.</h1>
        <p class="subtitle">Sign in to check your devices.</p>
    </header>
    <section class="card">
        <?php if (isset($error)): ?><p class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
        <form method="post">
            <div class="field"><label for="username">Username</label><input id="username" name="username" autocomplete="username" required></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
            <button type="submit" class="full-width">Sign in</button>
        </form>
    </section>
</main>
</body>
</html>
