<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) { Router::notFound(); return; }

$post = db()->queryOne(
    "SELECT p.*, u.username, u.first_name, u.last_name, u.avatar, u.bio as author_bio,
            m.path as featured_path
     FROM posts p
     LEFT JOIN users u ON p.author_id = u.id
     LEFT JOIN media m ON p.featured_image = m.id
     WHERE p.slug = ? AND p.type = 'post' AND p.status = 'published'",
    [$slug]
);

if (!$post) { Router::notFound(); return; }

$categories = db()->query(
    "SELECT c.name, c.slug FROM categories c
     JOIN post_categories pc ON c.id = pc.category_id
     WHERE pc.post_id = ?", [$post['id']]
);
$tags = db()->query(
    "SELECT t.name, t.slug FROM tags t
     JOIN post_tags pt ON t.id = pt.tag_id
     WHERE pt.post_id = ?", [$post['id']]
);

$comments = db()->query(
    "SELECT * FROM comments WHERE post_id=? AND status='approved' ORDER BY created_at ASC",
    [$post['id']]
);

// ── Captcha generálás (session-alapú) ────────────────────
if (session_status() === PHP_SESSION_NONE) session_start();

// Új captcha generálás ha még nincs vagy GET kérés
if ($_SERVER['REQUEST_METHOD'] === 'GET' || empty($_SESSION['captcha_a'])) {
    $a = rand(2, 9);
    $b = rand(2, 9);
    $_SESSION['captcha_a'] = $a;
    $_SESSION['captcha_b'] = $b;
    $_SESSION['captcha_answer'] = $a * $b;
} else {
    $a = $_SESSION['captcha_a'];
    $b = $_SESSION['captcha_b'];
}

// ── Hozzászólás mentés ────────────────────────────────────
$commentError   = '';
$commentSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $post['comment_status']) {
    $authorName   = trim($_POST['author_name']   ?? '');
    $authorEmail  = trim($_POST['author_email']  ?? '');
    $content      = trim($_POST['content']       ?? '');
    $captchaInput = trim($_POST['captcha_answer'] ?? '');

    if (!$authorName || !$content) {
        $commentError = 'Kérjük, töltsd ki a kötelező mezőket!';
    } elseif ($authorEmail && !filter_var($authorEmail, FILTER_VALIDATE_EMAIL)) {
        $commentError = 'Érvénytelen e-mail cím!';
    } elseif (!is_numeric($captchaInput) || (int)$captchaInput !== (int)($_SESSION['captcha_answer'] ?? -1)) {
        $commentError = 'Helytelen captcha válasz! Kérjük, oldd meg a számítási feladatot.';
        // Új captcha generálás hiba esetén
        $a = rand(2, 9);
        $b = rand(2, 9);
        $_SESSION['captcha_a'] = $a;
        $_SESSION['captcha_b'] = $b;
        $_SESSION['captcha_answer'] = $a * $b;
    } else {
        db()->execute(
            "INSERT INTO comments (post_id, author_name, author_email, content, status)
             VALUES (?,?,?,?,'pending')",
            [$post['id'], $authorName, $authorEmail, $content]
        );
        $commentSuccess = true;
        // Új captcha sikeres küldés után
        $a = rand(2, 9);
        $b = rand(2, 9);
        $_SESSION['captcha_a'] = $a;
        $_SESSION['captcha_b'] = $b;
        $_SESSION['captcha_answer'] = $a * $b;
    }
}

$prevPost = db()->queryOne(
    "SELECT title, slug FROM posts
     WHERE type='post' AND status='published' AND published_at < ?
     ORDER BY published_at DESC LIMIT 1",
    [$post['published_at']]
);
$nextPost = db()->queryOne(
    "SELECT title, slug FROM posts
     WHERE type='post' AND status='published' AND published_at > ?
     ORDER BY published_at ASC LIMIT 1",
    [$post['published_at']]
);

$siteName  = getSetting('site_name', SITE_NAME);
$metaTitle = $post['meta_title'] ?: $post['title'] . ' – ' . $siteName;
$metaDesc  = $post['meta_desc']  ?: mb_substr(strip_tags($post['excerpt'] ?: $post['content']), 0, 160);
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
<body class="single-post">

<?php require __DIR__ . '/partials/header.php'; ?>

<main class="container post-layout">

    <article class="post-article">

        <?php if ($post['featured_path']): ?>
            <div class="post-featured-img">
                <img src="<?= UPLOAD_URL . e($post['featured_path']) ?>"
                     alt="<?= e($post['title']) ?>">
            </div>
        <?php endif; ?>

        <header class="post-header">
            <?php if (!empty($categories)): ?>
                <div class="post-cats">
                    <?php foreach ($categories as $cat): ?>
                        <a href="<?= SITE_URL ?>/kategoria/<?= e($cat['slug']) ?>/"
                           class="post-cat"><?= e($cat['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <h1><?= e($post['title']) ?></h1>

            <div class="post-meta">
                <span class="post-author">
                    <?= e($post['first_name']
                        ? $post['first_name'] . ' ' . $post['last_name']
                        : $post['username']) ?>
                </span>
                <span class="post-date">
                    <?= formatDate($post['published_at'], 'Y. F j.') ?>
                </span>
                <?php if (!empty($tags)): ?>
                    <span class="post-tags">
                        <?php foreach ($tags as $tag): ?>
                            <a href="<?= SITE_URL ?>/cimke/<?= e($tag['slug']) ?>/"
                               class="post-tag">#<?= e($tag['name']) ?></a>
                        <?php endforeach; ?>
                    </span>
                <?php endif; ?>
            </div>
        </header>

        <?php if ($post['excerpt']): ?>
            <div class="post-excerpt"><?= $post['excerpt'] ?></div>
        <?php endif; ?>

        <div class="post-content">
            <?= $post['content'] ?>
        </div>

    </article>

    <nav class="post-navigation">
        <?php if ($prevPost): ?>
            <a href="<?= SITE_URL ?>/<?= e($prevPost['slug']) ?>/" class="post-nav-prev">
                ← <?= e($prevPost['title']) ?>
            </a>
        <?php endif; ?>
        <?php if ($nextPost): ?>
            <a href="<?= SITE_URL ?>/<?= e($nextPost['slug']) ?>/" class="post-nav-next">
                <?= e($nextPost['title']) ?> →
            </a>
        <?php endif; ?>
    </nav>

    <!-- Hozzászólások -->
    <?php if ($post['comment_status']): ?>
        <section class="comments-section">
            <h2><?= count($comments) ?> hozzászólás</h2>

            <?php if (!empty($comments)): ?>
                <div class="comments-list">
                    <?php foreach ($comments as $comment): ?>
                        <div class="comment">
                            <div class="comment-avatar">
                                <?= strtoupper(substr($comment['author_name'], 0, 1)) ?>
                            </div>
                            <div class="comment-body">
                                <div class="comment-meta">
                                    <strong><?= e($comment['author_name']) ?></strong>
                                    <span><?= formatDate($comment['created_at'], 'Y. m. d. H:i') ?></span>
                                </div>
                                <div class="comment-text"><?= e($comment['content']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="comment-form-wrap">
                <h3>Szólj hozzá!</h3>

                <?php if ($commentSuccess): ?>
                    <div class="alert-success">
                        ✅ Hozzászólásodat megkaptuk, hamarosan jóváhagyjuk.
                    </div>
                <?php endif; ?>

                <?php if ($commentError): ?>
                    <div class="alert-error"><?= e($commentError) ?></div>
                <?php endif; ?>

                <?php if (!$commentSuccess): ?>
                <form method="POST" class="comment-form">
                    <div class="form-row-2">
                        <div class="form-group">
                            <label>Neved *</label>
                            <input type="text" name="author_name"
                                   value="<?= e($_POST['author_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-group">
                            <label>E-mail (nem jelenik meg)</label>
                            <input type="email" name="author_email"
                                   value="<?= e($_POST['author_email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Hozzászólás *</label>
                        <textarea name="content" rows="5" required><?= e($_POST['content'] ?? '') ?></textarea>
                    </div>

                    <!-- Captcha -->
                    <div class="form-group captcha-group">
                        <label class="captcha-label">
                            🤖 Biztonsági ellenőrzés – Mennyi
                            <strong><?= $a ?> × <?= $b ?></strong>?
                        </label>
                        <input type="number" name="captcha_answer"
                               placeholder="Írd be az eredményt"
                               class="captcha-input"
                               min="0" max="999"
                               autocomplete="off" required>
                    </div>

                    <button type="submit" class="btn-submit">Küldés</button>
                </form>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

</main>

<?php require __DIR__ . '/partials/footer.php'; ?>

</body>
</html>
