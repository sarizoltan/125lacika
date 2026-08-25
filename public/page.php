<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';

$pageSlug = $_GET['page_slug'] ?? '';
$slug     = $pageSlug ? basename($pageSlug) : '';
if (!$slug) { Router::notFound(); return; }

$page = db()->queryOne(
    "SELECT p.*, u.username, u.first_name, u.last_name,
            m.path as featured_path,
            parent.slug as parent_slug
     FROM posts p
     LEFT JOIN users u ON p.author_id = u.id
     LEFT JOIN media m ON p.featured_image = m.id
     LEFT JOIN posts parent ON p.parent_id = parent.id
     WHERE p.slug = ? AND p.type = 'page' AND p.status = 'published'",
    [$slug]
);

if (!$page) { Router::notFound(); return; }

$siteName  = getSetting('site_name', SITE_NAME);
$metaTitle = $page['meta_title'] ?: $page['title'] . ' – ' . $siteName;
$metaDesc  = $page['meta_desc']  ?: mb_substr(strip_tags($page['content']), 0, 160);
$template  = $page['template'] ?: 'default';
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($metaTitle) ?></title>
    <meta name="description" content="<?= e($metaDesc) ?>">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/frontend.css">
</head>
<body class="page-template-<?= e($template) ?>">

<?php require __DIR__ . '/partials/header.php'; ?>

<main class="<?= $template === 'full-width' ? 'container-full' : 'container' ?> page-layout">

    <?php if ($page['featured_path'] && $template !== 'full-width'): ?>
        <div class="page-featured-img">
            <img src="<?= UPLOAD_URL . e($page['featured_path']) ?>"
                 alt="<?= e($page['title']) ?>">
        </div>
    <?php endif; ?>

    <div class="page-<?= e($template) ?>-layout">

        <?php if ($template === 'sidebar-left'): ?>
            <?php require __DIR__ . '/partials/sidebar.php'; ?>
        <?php endif; ?>

        <article class="page-content">
            <h1><?= e($page['title']) ?></h1>
            <div class="page-body">
                <?= $page['content'] ?>
            </div>
        </article>

        <?php if ($template === 'sidebar-right'): ?>
            <?php require __DIR__ . '/partials/sidebar.php'; ?>
        <?php endif; ?>

    </div>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>

</body>
</html>