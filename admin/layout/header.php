<?php
require_once __DIR__ . '/../../core/config.php';
require_once __DIR__ . '/../../core/db.php';
require_once __DIR__ . '/../../core/auth.php';
require_once __DIR__ . '/../../core/helpers.php';

Auth::require();
$currentUser = Auth::user();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Admin') ?> – <?= e(SITE_NAME) ?></title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/admin.css">

    <?php if (!empty($extraCss)): ?>
        <?php foreach ($extraCss as $css): ?>
            <link rel="stylesheet" href="<?= e($css) ?>">
        <?php endforeach; ?>
    <?php endif; ?>
</head>
<body class="admin-body">

<!-- Sidebar -->
<aside class="sidebar" id="sidebar">

    <div class="sidebar-logo">
        <a href="<?= ADMIN_URL ?>/index.php">
            <span class="logo-icon">⚡</span>
            <span class="logo-text"><?= e(SITE_NAME) ?></span>
        </a>
    </div>

    <nav class="sidebar-nav">

        <a href="<?= ADMIN_URL ?>/index.php"
           class="nav-item <?= $currentPage === 'index' ? 'active' : '' ?>">
            <span class="nav-icon">📊</span>
            <span class="nav-label">Vezérlőpult</span>
        </a>

        <div class="nav-group">
            <div class="nav-group-label">Tartalom</div>

            <a href="<?= ADMIN_URL ?>/posts.php"
               class="nav-item <?= $currentPage === 'posts' ? 'active' : '' ?>">
                <span class="nav-icon">📝</span>
                <span class="nav-label">Bejegyzések</span>
            </a>

            <a href="<?= ADMIN_URL ?>/pages.php"
               class="nav-item <?= $currentPage === 'pages' ? 'active' : '' ?>">
                <span class="nav-icon">📄</span>
                <span class="nav-label">Oldalak</span>
            </a>

            <a href="<?= ADMIN_URL ?>/media.php"
               class="nav-item <?= $currentPage === 'media' ? 'active' : '' ?>">
                <span class="nav-icon">🖼️</span>
                <span class="nav-label">Médiatár</span>
            </a>

            <a href="<?= ADMIN_URL ?>/comments.php"
               class="nav-item <?= $currentPage === 'comments' ? 'active' : '' ?>">
                <span class="nav-icon">💬</span>
                <span class="nav-label">Hozzászólások</span>
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Megjelenés</div>

            <a href="<?= ADMIN_URL ?>/menus.php"
               class="nav-item <?= $currentPage === 'menus' ? 'active' : '' ?>">
                <span class="nav-icon">🧭</span>
                <span class="nav-label">Menük</span>
            </a>

            <a href="<?= ADMIN_URL ?>/homepage-editor.php"
               class="nav-item <?= $currentPage === 'homepage-editor' ? 'active' : '' ?>">
                <span class="nav-icon">🏠</span>
                <span class="nav-label">Főoldal szerkesztő</span>
            </a>
        </div>

        <div class="nav-group">
            <div class="nav-group-label">Beállítások</div>

            <a href="<?= ADMIN_URL ?>/users.php"
               class="nav-item <?= $currentPage === 'users' ? 'active' : '' ?>">
                <span class="nav-icon">👥</span>
                <span class="nav-label">Felhasználók</span>
            </a>

            <a href="<?= ADMIN_URL ?>/contact.php"
               class="nav-item <?= $currentPage === 'contact' ? 'active' : '' ?>">
                <span class="nav-icon">📞</span>
                <span class="nav-label">Kapcsolat</span>
            </a>

            <a href="<?= ADMIN_URL ?>/permalinks.php"
               class="nav-item <?= $currentPage === 'permalinks' ? 'active' : '' ?>">
                <span class="nav-icon">🔗</span>
                <span class="nav-label">Hivatkozások</span>
            </a>

            <a href="<?= ADMIN_URL ?>/export-import.php"
               class="nav-item <?= $currentPage === 'export-import' ? 'active' : '' ?>">
                <span class="nav-icon">📦</span>
                <span class="nav-label">Export / Import</span>
            </a>
        </div>

    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="user-avatar">
                <?php if ($currentUser['avatar']): ?>
                    <img src="<?= e($currentUser['avatar']) ?>" alt="">
                <?php else: ?>
                    <span><?= strtoupper(substr($currentUser['first_name'] ?: $currentUser['username'], 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div class="user-info">
                <div class="user-name"><?= e($currentUser['first_name'] ? $currentUser['first_name'] . ' ' . $currentUser['last_name'] : $currentUser['username']) ?></div>
                <div class="user-role"><?= e(ucfirst($currentUser['role'])) ?></div>
            </div>
        </div>
        <a href="<?= ADMIN_URL ?>/logout.php" class="btn-logout" title="Kijelentkezés">↩</a>
    </div>

</aside>

<!-- Mobil overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Fő tartalom -->
<div class="admin-main">

    <!-- Top bar -->
    <header class="topbar">
        <button class="topbar-toggle" id="sidebarToggle">☰</button>
        <div class="topbar-title"><?= e($pageTitle ?? 'Admin') ?></div>
        <div class="topbar-right">
            <a href="<?= SITE_URL ?>" target="_blank" class="btn btn-secondary btn-sm">
                🌐 Weboldal megtekintése
            </a>
        </div>
    </header>

    <!-- Flash üzenet -->
    <?php showFlash(); ?>

    <!-- Tartalom kezdete -->
    <main class="admin-content">