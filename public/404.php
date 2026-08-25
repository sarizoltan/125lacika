<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/helpers.php';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 – Az oldal nem található</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/frontend.css">
</head>
<body>
<div style="text-align:center;padding:80px 20px;">
    <div style="font-size:80px;">🔍</div>
    <h1 style="font-size:48px;margin:16px 0;">404</h1>
    <p style="font-size:18px;color:#666;margin-bottom:24px;">
        Az oldal nem található.
    </p>
    <a href="<?= SITE_URL ?>"
       style="display:inline-block;padding:12px 28px;background:#2271b1;color:white;
              border-radius:4px;text-decoration:none;font-weight:600;">
        ← Vissza a főoldalra
    </a>
</div>
</body>
</html>