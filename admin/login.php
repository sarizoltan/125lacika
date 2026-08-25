<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::start();

// Ha már be van jelentkezve
if (Auth::check()) {
    redirect(ADMIN_URL . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Kérjük, töltsd ki az összes mezőt.';
    } else {
        $result = Auth::login($username, $password);
        if ($result['success']) {
            redirect(ADMIN_URL . '/index.php');
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bejelentkezés – <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/admin.css">
</head>
<body class="login-page">

<div class="login-wrapper">
    <div class="login-box">

        <div class="login-logo">
            <h1><?= e(SITE_NAME) ?></h1>
            <p>Admin felület</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Felhasználónév vagy e-mail</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    value="<?= e($_POST['username'] ?? '') ?>"
                    autocomplete="username"
                    autofocus
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Jelszó</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-full">
                Bejelentkezés
            </button>
        </form>

    </div>
</div>

</body>
</html>