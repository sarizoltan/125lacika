<aside class="page-sidebar">
    <!-- Legutóbbi bejegyzések -->
    <?php
    $recentPosts = db()->query(
        "SELECT title, slug, published_at FROM posts
         WHERE type='post' AND status='published'
         ORDER BY published_at DESC LIMIT 5"
    );
    if (!empty($recentPosts)): ?>
        <div class="sidebar-widget">
            <h3 class="widget-title">Legutóbbi bejegyzések</h3>
            <ul class="widget-post-list">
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

    <!-- Kategóriák -->
    <?php
    $cats = db()->query(
        "SELECT c.name, c.slug, COUNT(pc.post_id) as cnt
         FROM categories c
         LEFT JOIN post_categories pc ON c.id = pc.category_id
         GROUP BY c.id ORDER BY cnt DESC"
    );
    if (!empty($cats)): ?>
        <div class="sidebar-widget">
            <h3 class="widget-title">Kategóriák</h3>
            <ul class="widget-cat-list">
                <?php foreach ($cats as $cat): ?>
                    <li>
                        <a href="<?= SITE_URL ?>/kategoria/<?= e($cat['slug']) ?>/">
                            <?= e($cat['name']) ?>
                            <span>(<?= $cat['cnt'] ?>)</span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
</aside>