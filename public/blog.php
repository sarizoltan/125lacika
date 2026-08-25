<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';

function hp($key, $default = '') { return getSetting($key, $default); }

// Paraméterek
$paged    = max(1, (int)($_GET['paged']    ?? 1));
$category = trim($_GET['category'] ?? '');
$tag      = trim($_GET['tag']      ?? '');
$author   = trim($_GET['author']   ?? '');
$year     = (int)($_GET['year']    ?? 0);
$month    = (int)($_GET['month']   ?? 0);
$search   = trim($_GET['s']        ?? '');

$perPage  = (int)hp('posts_per_page', 10);
$offset   = ($paged - 1) * $perPage;

// Alap lekérdezés
$where  = ["p.type = 'post'", "p.status = 'published'"];
$params = [];

// Kategória szűrő
$currentCategory = null;
if ($category) {
    $currentCategory = db()->queryOne(
        "SELECT * FROM categories WHERE slug=?", [$category]
    );
    if (!$currentCategory) { Router::notFound(); return; }
    $where[]  = "EXISTS (SELECT 1 FROM post_categories pc
                         JOIN categories c ON pc.category_id = c.id
                         WHERE pc.post_id = p.id AND c.slug = ?)";
    $params[] = $category;
}

// Címke szűrő
$currentTag = null;
if ($tag) {
    $currentTag = db()->queryOne("SELECT * FROM tags WHERE slug=?", [$tag]);
    if (!$currentTag) { Router::notFound(); return; }
    $where[]  = "EXISTS (SELECT 1 FROM post_tags pt
                         JOIN tags t ON pt.tag_id = t.id
                         WHERE pt.post_id = p.id AND t.slug = ?)";
    $params[] = $tag;
}

// Szerző szűrő
$currentAuthor = null;
if ($author) {
    $currentAuthor = db()->queryOne(
        "SELECT * FROM users WHERE username=?", [$author]
    );
    if (!$currentAuthor) { Router::notFound(); return; }
    $where[]  = "p.author_id = ?";
    $params[] = $currentAuthor['id'];
}

// Dátum szűrő
if ($year)  { $where[] = "YEAR(p.published_at) = $year"; }
if ($month) { $where[] = "MONTH(p.published_at) = $month"; }

// Keresés
if ($search) {
    $where[]  = "(p.title LIKE ? OR p.content LIKE ? OR p.excerpt LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereStr   = implode(' AND ', $where);
$total      = db()->queryOne(
    "SELECT COUNT(*) as cnt FROM posts p WHERE $whereStr", $params
)['cnt'];
$totalPages = max(1, ceil($total / $perPage));

// Bejegyzések
$posts = db()->query(
    "SELECT p.*,
            u.username, u.first_name, u.last_name,
            m.path as featured_path
     FROM posts p
     LEFT JOIN users u ON p.author_id = u.id
     LEFT JOIN media m ON p.featured_image = m.id
     WHERE $whereStr
     ORDER BY p.published_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

// Minden bejegyzéshez kategóriák
foreach ($posts as &$post) {
    $post['categories'] = db()->query(
        "SELECT c.name, c.slug FROM categories c
         JOIN post_categories pc ON c.id = pc.category_id
         WHERE pc.post_id = ?", [$post['id']]
    );
}
unset($post);

// Sidebar adatok
$allCategories = db()->query(
    "SELECT c.*, COUNT(pc.post_id) as post_count
     FROM categories c
     LEFT JOIN post_categories pc ON c.id = pc.category_id
     LEFT JOIN posts p ON pc.post_id = p.id AND p.status='published'
     GROUP BY c.id
     HAVING post_count > 0
     ORDER BY post_count DESC"
);

$allTags = db()->query(
    "SELECT t.*, COUNT(pt.post_id) as post_count
     FROM tags t
     LEFT JOIN post_tags pt ON t.id = pt.tag_id
     LEFT JOIN posts p ON pt.post_id = p.id AND p.status='published'
     GROUP BY t.id
     HAVING post_count > 0
     ORDER BY post_count DESC
     LIMIT 20"
);

$recentPosts = db()->query(
    "SELECT id, title, slug, published_at, featured_image FROM posts
     WHERE type='post' AND status='published'
     ORDER BY published_at DESC LIMIT 5"
);

// Oldalcím
$siteName  = hp('site_name', SITE_NAME);
$pageTitle = 'Blog';
if ($currentCategory) $pageTitle = $currentCategory['name'];
elseif ($currentTag)  $pageTitle = '#' . $currentTag['name'];
elseif ($currentAuthor) $pageTitle = $currentAuthor['first_name']
    ? $currentAuthor['first_name'] . ' ' . $currentAuthor['last_name']
    : $currentAuthor['username'];
elseif ($search) $pageTitle = 'Keresés: ' . $search;
elseif ($year)   $pageTitle = $year . ($month ? '. ' . $month . '.' : '');

$metaTitle = $pageTitle . ' – ' . $siteName;
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($metaTitle) ?></title>
    <meta name="description" content="<?= e($siteName) ?> blog – legújabb bejegyzések.">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/frontend.css">
</head>
<body class="blog-page">

<?php require __DIR__ . '/partials/header.php'; ?>

<main class="container blog-layout">

    <!-- BAL OLDAL – bejegyzések -->
    <div class="blog-main">

        <!-- Archívum fejléc -->
        <div class="archive-header">
            <?php if ($currentCategory): ?>
                <div class="archive-label">Kategória</div>
                <h1><?= e($currentCategory['name']) ?></h1>
                <?php if ($currentCategory['description']): ?>
                    <p><?= e($currentCategory['description']) ?></p>
                <?php endif; ?>
            <?php elseif ($currentTag): ?>
                <div class="archive-label">Címke</div>
                <h1>#<?= e($currentTag['name']) ?></h1>
            <?php elseif ($currentAuthor): ?>
                <div class="archive-label">Szerző</div>
                <h1><?= e($currentAuthor['first_name']
                    ? $currentAuthor['first_name'].' '.$currentAuthor['last_name']
                    : $currentAuthor['username']) ?></h1>
                <?php if ($currentAuthor['bio']): ?>
                    <p><?= e($currentAuthor['bio']) ?></p>
                <?php endif; ?>
            <?php elseif ($search): ?>
                <div class="archive-label">Keresési eredmények</div>
                <h1>„<?= e($search) ?>"</h1>
                <p><?= $total ?> találat</p>
            <?php elseif ($year): ?>
                <div class="archive-label">Archívum</div>
                <h1><?= $year ?><?= $month ? '. ' . $month . '.' : '' ?></h1>
            <?php else: ?>
                <h1>Blog</h1>
            <?php endif; ?>
        </div>

        <!-- Keresőmező -->
        <form method="GET" action="<?= SITE_URL ?>/blog" class="blog-search-form">
            <input type="text" name="s" value="<?= e($search) ?>"
                   placeholder="Keresés a bejegyzések között...">
            <button type="submit">🔍</button>
        </form>

        <!-- Bejegyzés lista -->
        <?php if (empty($posts)): ?>
            <div class="blog-empty">
                <p>Nem található bejegyzés.</p>
                <a href="<?= SITE_URL ?>/blog" class="btn-back">← Vissza a bloghoz</a>
            </div>
        <?php else: ?>
            <div class="blog-list">
                <?php foreach ($posts as $post): ?>
                    <article class="blog-list-item">

                        <?php if ($post['featured_path']): ?>
                            <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/"
                               class="blog-list-img">
                                <img src="<?= UPLOAD_URL . e($post['featured_path']) ?>"
                                     alt="<?= e($post['title']) ?>">
                            </a>
                        <?php endif; ?>

                        <div class="blog-list-body">

                            <!-- Kategóriák -->
                            <?php if (!empty($post['categories'])): ?>
                                <div class="blog-list-cats">
                                    <?php foreach ($post['categories'] as $cat): ?>
                                        <a href="<?= SITE_URL ?>/kategoria/<?= e($cat['slug']) ?>/"
                                           class="blog-cat-link">
                                            <?= e($cat['name']) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <h2>
                                <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/">
                                    <?= e($post['title']) ?>
                                </a>
                            </h2>

                            <!-- Meta -->
                            <div class="blog-list-meta">
                                <span class="meta-author">
                                    <?= e($post['first_name']
                                        ? $post['first_name'].' '.$post['last_name']
                                        : $post['username']) ?>
                                </span>
                                <span class="meta-sep">·</span>
                                <span class="meta-date">
                                    <?= formatDate($post['published_at'], 'Y. F j.') ?>
                                </span>
                            </div>

                            <!-- Kivonat -->
                            <?php
                            $excerpt = $post['excerpt']
                                ? strip_tags($post['excerpt'])
                                : mb_substr(strip_tags($post['content']), 0, 180);
                            if ($excerpt): ?>
                                <p class="blog-list-excerpt">
                                    <?= e($excerpt) ?>...
                                </p>
                            <?php endif; ?>

                            <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/"
                               class="blog-read-more">
                                Olvasd tovább →
                            </a>

                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Lapozó -->
            <?php if ($totalPages > 1): ?>
                <nav class="blog-pagination">
                    <?php
                    // Alap URL összeállítás
                    $baseUrl = SITE_URL . '/blog';
                    if ($category) $baseUrl = SITE_URL . '/kategoria/' . $category;
                    elseif ($tag)  $baseUrl = SITE_URL . '/cimke/' . $tag;
                    $queryParts = [];
                    if ($search) $queryParts[] = 's=' . urlencode($search);

                    for ($i = 1; $i <= $totalPages; $i++):
                        $url = $baseUrl . '/oldal/' . $i;
                        if ($queryParts) $url .= '?' . implode('&', $queryParts);
                    ?>
                        <a href="<?= $url ?>"
                           class="<?= $i === $paged ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>

    </div>

    <!-- JOBB OLDAL – sidebar -->
    <aside class="blog-sidebar">

        <!-- Keresés -->
        <div class="sidebar-widget">
            <h3 class="widget-title">Keresés</h3>
            <form method="GET" action="<?= SITE_URL ?>/blog" class="sidebar-search">
                <input type="text" name="s" value="<?= e($search) ?>"
                       placeholder="Keresés...">
                <button type="submit">→</button>
            </form>
        </div>

        <!-- Kategóriák -->
        <?php if (!empty($allCategories)): ?>
            <div class="sidebar-widget">
                <h3 class="widget-title">Kategóriák</h3>
                <ul class="widget-list">
                    <?php foreach ($allCategories as $cat): ?>
                        <li class="<?= $category === $cat['slug'] ? 'active' : '' ?>">
                            <a href="<?= SITE_URL ?>/kategoria/<?= e($cat['slug']) ?>/">
                                <?= e($cat['name']) ?>
                            </a>
                            <span class="widget-count"><?= $cat['post_count'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Legutóbbi bejegyzések -->
        <?php if (!empty($recentPosts)): ?>
            <div class="sidebar-widget">
                <h3 class="widget-title">Legutóbbi bejegyzések</h3>
                <ul class="widget-recent-posts">
                    <?php foreach ($recentPosts as $rp): ?>
                        <li>
                            <a href="<?= SITE_URL ?>/<?= e($rp['slug']) ?>/">
                                <?= e($rp['title']) ?>
                            </a>
                            <span><?= formatDate($rp['published_at'], 'Y. m. d.') ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Címkék -->
        <?php if (!empty($allTags)): ?>
            <div class="sidebar-widget">
                <h3 class="widget-title">Címkék</h3>
                <div class="widget-tags">
                    <?php foreach ($allTags as $t): ?>
                        <a href="<?= SITE_URL ?>/cimke/<?= e($t['slug']) ?>/"
                           class="widget-tag <?= $tag === $t['slug'] ? 'active' : '' ?>">
                            #<?= e($t['name']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </aside>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>

</body>
</html>