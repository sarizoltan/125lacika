<?php
$pageTitle = 'Vezérlőpult';
require_once __DIR__ . '/layout/header.php';

// Statisztikák
$totalPosts    = db()->queryOne("SELECT COUNT(*) as cnt FROM posts WHERE type='post' AND status='published'")['cnt'];
$totalPages    = db()->queryOne("SELECT COUNT(*) as cnt FROM posts WHERE type='page' AND status='published'")['cnt'];
$totalComments = db()->queryOne("SELECT COUNT(*) as cnt FROM comments WHERE status='approved'")['cnt'];
$pendingComments = db()->queryOne("SELECT COUNT(*) as cnt FROM comments WHERE status='pending'")['cnt'];
$totalMedia    = db()->queryOne("SELECT COUNT(*) as cnt FROM media")['cnt'];
$totalUsers    = db()->queryOne("SELECT COUNT(*) as cnt FROM users WHERE status=1")['cnt'];

// Legutóbbi bejegyzések
$recentPosts = db()->query(
    "SELECT p.id, p.title, p.status, p.created_at, u.username 
     FROM posts p 
     LEFT JOIN users u ON p.author_id = u.id 
     WHERE p.type = 'post' 
     ORDER BY p.created_at DESC 
     LIMIT 5"
);

// Legutóbbi kommentek
$recentComments = db()->query(
    "SELECT c.*, p.title as post_title 
     FROM comments c 
     LEFT JOIN posts p ON c.post_id = p.id 
     ORDER BY c.created_at DESC 
     LIMIT 5"
);
?>

<div class="dashboard">

    <!-- Stat kártyák -->
    <div class="stat-cards">

        <div class="stat-card">
            <div class="stat-icon" style="background:#e8f0fb;">📝</div>
            <div class="stat-info">
                <div class="stat-number"><?= $totalPosts ?></div>
                <div class="stat-label">Bejegyzés</div>
            </div>
            <a href="<?= ADMIN_URL ?>/posts.php" class="stat-link">Összes →</a>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background:#eafaf0;">📄</div>
            <div class="stat-info">
                <div class="stat-number"><?= $totalPages ?></div>
                <div class="stat-label">Oldal</div>
            </div>
            <a href="<?= ADMIN_URL ?>/pages.php" class="stat-link">Összes →</a>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background:#fef9e7;">💬</div>
            <div class="stat-info">
                <div class="stat-number"><?= $totalComments ?></div>
                <div class="stat-label">Hozzászólás</div>
            </div>
            <?php if ($pendingComments > 0): ?>
                <a href="<?= ADMIN_URL ?>/comments.php?status=pending" class="stat-link warning">
                    <?= $pendingComments ?> függőben →
                </a>
            <?php else: ?>
                <a href="<?= ADMIN_URL ?>/comments.php" class="stat-link">Összes →</a>
            <?php endif; ?>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background:#fdf0f0;">🖼️</div>
            <div class="stat-info">
                <div class="stat-number"><?= $totalMedia ?></div>
                <div class="stat-label">Média fájl</div>
            </div>
            <a href="<?= ADMIN_URL ?>/media.php" class="stat-link">Összes →</a>
        </div>

        <div class="stat-card">
            <div class="stat-icon" style="background:#f0f0fb;">👥</div>
            <div class="stat-info">
                <div class="stat-number"><?= $totalUsers ?></div>
                <div class="stat-label">Felhasználó</div>
            </div>
            <a href="<?= ADMIN_URL ?>/users.php" class="stat-link">Összes →</a>
        </div>

    </div>

    <!-- Gyors műveletek -->
    <div class="quick-actions">
        <h3>Gyors műveletek</h3>
        <div class="quick-btns">
            <a href="<?= ADMIN_URL ?>/posts.php?action=new" class="btn btn-primary">+ Új bejegyzés</a>
            <a href="<?= ADMIN_URL ?>/pages.php?action=new" class="btn btn-secondary">+ Új oldal</a>
            <a href="<?= ADMIN_URL ?>/media.php?action=upload" class="btn btn-secondary">+ Feltöltés</a>
            <a href="<?= ADMIN_URL ?>/users.php?action=new" class="btn btn-secondary">+ Új felhasználó</a>
        </div>
    </div>

    <!-- Alt két oszlop -->
    <div class="dashboard-grid">

        <!-- Legutóbbi bejegyzések -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>Legutóbbi bejegyzések</h3>
                <a href="<?= ADMIN_URL ?>/posts.php">Összes</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Cím</th>
                        <th>Szerző</th>
                        <th>Státusz</th>
                        <th>Dátum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentPosts)): ?>
                        <tr><td colspan="4" class="empty">Még nincs bejegyzés.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentPosts as $post): ?>
                            <tr>
                                <td>
                                    <a href="<?= ADMIN_URL ?>/posts.php?action=edit&id=<?= $post['id'] ?>">
                                        <?= e($post['title']) ?>
                                    </a>
                                </td>
                                <td><?= e($post['username']) ?></td>
                                <td>
                                    <span class="badge badge-<?= $post['status'] ?>">
                                        <?= e($post['status']) ?>
                                    </span>
                                </td>
                                <td><?= formatDate($post['created_at'], 'Y.m.d') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Legutóbbi kommentek -->
        <div class="dashboard-card">
            <div class="card-header">
                <h3>Legutóbbi hozzászólások</h3>
                <a href="<?= ADMIN_URL ?>/comments.php">Összes</a>
            </div>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Szerző</th>
                        <th>Bejegyzés</th>
                        <th>Státusz</th>
                        <th>Dátum</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentComments)): ?>
                        <tr><td colspan="4" class="empty">Még nincs hozzászólás.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentComments as $c): ?>
                            <tr>
                                <td><?= e($c['author_name']) ?></td>
                                <td>
                                    <a href="<?= ADMIN_URL ?>/comments.php?post_id=<?= $c['post_id'] ?>">
                                        <?= e(mb_substr($c['post_title'], 0, 25)) ?>...
                                    </a>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $c['status'] ?>">
                                        <?= e($c['status']) ?>
                                    </span>
                                </td>
                                <td><?= formatDate($c['created_at'], 'Y.m.d') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>