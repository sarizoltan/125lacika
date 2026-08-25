<?php
// ── POST feldolgozás ELŐBB – header.php ELŐTT ────────────
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();
$currentUser = Auth::user();

$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ── TÖRLÉS ──────────────────────────────────────────────
if ($action === 'delete' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE posts SET status='trash' WHERE id=? AND type='post'", [$id]);
    setFlash('success', 'Bejegyzés a kukába került.');
    redirect(ADMIN_URL . '/posts.php');
}

if ($action === 'delete_permanent' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("DELETE FROM posts WHERE id=? AND type='post'", [$id]);
    setFlash('success', 'Bejegyzés véglegesen törölve.');
    redirect(ADMIN_URL . '/posts.php');
}

if ($action === 'restore' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE posts SET status='draft' WHERE id=? AND type='post'", [$id]);
    setFlash('success', 'Bejegyzés visszaállítva.');
    redirect(ADMIN_URL . '/posts.php');
}

// ── BULK MŰVELETEK ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $bulkAction = $_POST['bulk_action'];
    $ids        = array_map('intval', $_POST['ids'] ?? []);

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        switch ($bulkAction) {
            case 'publish':
                db()->execute(
                    "UPDATE posts SET status='published', published_at=NOW()
                     WHERE id IN ($placeholders) AND type='post'", $ids
                );
                setFlash('success', count($ids) . ' bejegyzés közzétéve.');
                break;
            case 'draft':
                db()->execute(
                    "UPDATE posts SET status='draft'
                     WHERE id IN ($placeholders) AND type='post'", $ids
                );
                setFlash('success', count($ids) . ' bejegyzés vázlatra állítva.');
                break;
            case 'trash':
                db()->execute(
                    "UPDATE posts SET status='trash'
                     WHERE id IN ($placeholders) AND type='post'", $ids
                );
                setFlash('success', count($ids) . ' bejegyzés kukába helyezve.');
                break;
            case 'delete':
                db()->execute(
                    "DELETE FROM posts WHERE id IN ($placeholders) AND type='post'", $ids
                );
                setFlash('success', count($ids) . ' bejegyzés véglegesen törölve.');
                break;
        }
    }
    redirect(ADMIN_URL . '/posts.php');
}

// ── MENTÉS (új + szerkesztés) ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['bulk_action'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');

    $postId        = (int)($_POST['post_id'] ?? 0);
    $title         = trim($_POST['title'] ?? '');
    $content       = $_POST['content'] ?? '';
    $excerpt       = trim($_POST['excerpt'] ?? '');
    $status        = $_POST['status'] ?? 'draft';
    $metaTitle     = trim($_POST['meta_title'] ?? '');
    $metaDesc      = trim($_POST['meta_desc'] ?? '');
    $featuredImg   = (int)($_POST['featured_image'] ?? 0) ?: null;
    $commentStatus = isset($_POST['comment_status']) ? 1 : 0;
    $publishedAt   = !empty($_POST['published_at']) ? $_POST['published_at'] : null;
    $categories    = $_POST['categories'] ?? [];
    $tags          = trim($_POST['tags'] ?? '');

    if (empty($title)) {
        setFlash('error', 'A cím megadása kötelező.');
        redirect(ADMIN_URL . '/posts.php?action=' . ($postId ? 'edit&id=' . $postId : 'new'));
    }

    $slug = uniqueSlug(
        !empty($_POST['slug']) ? slugify($_POST['slug']) : slugify($title),
        'posts',
        $postId ?: null
    );

    if ($status === 'published' && !$publishedAt) {
        $publishedAt = date('Y-m-d H:i:s');
    }

    if ($postId) {
        db()->execute(
            "UPDATE posts SET
                title=?, slug=?, content=?, excerpt=?, status=?,
                meta_title=?, meta_desc=?, featured_image=?,
                comment_status=?, published_at=?, updated_at=NOW()
             WHERE id=? AND type='post'",
            [
                $title, $slug, $content, $excerpt, $status,
                $metaTitle, $metaDesc, $featuredImg,
                $commentStatus, $publishedAt,
                $postId
            ]
        );
        setFlash('success', 'Bejegyzés mentve.');
    } else {
        db()->execute(
            "INSERT INTO posts
                (title, slug, content, excerpt, type, status, author_id,
                 meta_title, meta_desc, featured_image, comment_status, published_at)
             VALUES (?,?,?,?,'post',?,?,?,?,?,?,?)",
            [
                $title, $slug, $content, $excerpt, $status,
                $currentUser['id'], $metaTitle, $metaDesc,
                $featuredImg, $commentStatus, $publishedAt
            ]
        );
        $postId = db()->lastInsertId();
        setFlash('success', 'Bejegyzés létrehozva.');
    }

    // Kategóriák mentése
    db()->execute("DELETE FROM post_categories WHERE post_id=?", [$postId]);
    foreach ((array)$categories as $catId) {
        $catId = (int)$catId;
        if ($catId) {
            db()->execute(
                "INSERT IGNORE INTO post_categories (post_id, category_id) VALUES (?,?)",
                [$postId, $catId]
            );
        }
    }

    // Címkék mentése
    db()->execute("DELETE FROM post_tags WHERE post_id=?", [$postId]);
    if (!empty($tags)) {
        foreach (explode(',', $tags) as $tagName) {
            $tagName = trim($tagName);
            if (!$tagName) continue;
            $tagSlug = slugify($tagName);
            $tag     = db()->queryOne("SELECT id FROM tags WHERE slug=?", [$tagSlug]);
            if (!$tag) {
                db()->execute(
                    "INSERT INTO tags (name, slug) VALUES (?,?)",
                    [$tagName, $tagSlug]
                );
                $tagId = db()->lastInsertId();
            } else {
                $tagId = $tag['id'];
            }
            db()->execute(
                "INSERT IGNORE INTO post_tags (post_id, tag_id) VALUES (?,?)",
                [$postId, $tagId]
            );
        }
    }

    redirect(ADMIN_URL . '/posts.php?action=edit&id=' . $postId);
}

// ── SZERKESZTÉS / ÚJ ────────────────────────────────────
if ($action === 'edit' || $action === 'new') {
    $post = $id
        ? db()->queryOne("SELECT * FROM posts WHERE id=? AND type='post'", [$id])
        : null;

    if ($id && !$post) {
        setFlash('error', 'A bejegyzés nem található.');
        redirect(ADMIN_URL . '/posts.php');
    }

    $allCategories = db()->query("SELECT * FROM categories ORDER BY name");

    $postCategories = $id ? array_column(
        db()->query(
            "SELECT category_id FROM post_categories WHERE post_id=?", [$id]
        ),
        'category_id'
    ) : [];

    $postTags = $id ? db()->query(
        "SELECT t.name FROM tags t
         JOIN post_tags pt ON t.id = pt.tag_id
         WHERE pt.post_id=?", [$id]
    ) : [];
    $postTagsStr = implode(', ', array_column($postTags, 'name'));

    $featuredMedia = ($post && $post['featured_image'])
        ? db()->queryOne("SELECT * FROM media WHERE id=?", [$post['featured_image']])
        : null;

    // MOST jön a header
    $pageTitle = $post ? e($post['title']) : 'Új bejegyzés';
    require_once __DIR__ . '/layout/header.php';
    require_once __DIR__ . '/layout/post-editor.php';
    require_once __DIR__ . '/layout/footer.php';
    exit;
}

// ── LISTA ────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'all';
$search       = trim($_GET['s'] ?? '');
$page         = max(1, (int)($_GET['paged'] ?? 1));
$perPage      = 20;
$offset       = ($page - 1) * $perPage;

$where  = ["p.type = 'post'"];
$params = [];

if ($statusFilter !== 'all') {
    $where[]  = "p.status = ?";
    $params[] = $statusFilter;
} else {
    $where[] = "p.status != 'trash'";
}

if ($search) {
    $where[]  = "p.title LIKE ?";
    $params[] = '%' . $search . '%';
}

$whereStr   = implode(' AND ', $where);
$total      = db()->queryOne(
    "SELECT COUNT(*) as cnt FROM posts p WHERE $whereStr", $params
)['cnt'];
$totalPages = ceil($total / $perPage);

$posts = db()->query(
    "SELECT p.*, u.username
     FROM posts p
     LEFT JOIN users u ON p.author_id = u.id
     WHERE $whereStr
     ORDER BY p.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$statusCounts = [];
foreach (['published','draft','scheduled','trash'] as $s) {
    $statusCounts[$s] = db()->queryOne(
        "SELECT COUNT(*) as cnt FROM posts WHERE type='post' AND status=?", [$s]
    )['cnt'];
}

// MOST jön a header
$pageTitle = 'Bejegyzések';
require_once __DIR__ . '/layout/header.php';
?>

<div class="page-header">
    <h2>Bejegyzések</h2>
    <a href="<?= ADMIN_URL ?>/posts.php?action=new" class="btn btn-primary">+ Új bejegyzés</a>
</div>

<div class="status-tabs">
    <a href="?status=all"       class="<?= $statusFilter==='all'       ? 'active':'' ?>">Összes</a>
    <a href="?status=published" class="<?= $statusFilter==='published' ? 'active':'' ?>">
        Közzétett <span>(<?= $statusCounts['published'] ?>)</span>
    </a>
    <a href="?status=draft"     class="<?= $statusFilter==='draft'     ? 'active':'' ?>">
        Vázlat <span>(<?= $statusCounts['draft'] ?>)</span>
    </a>
    <a href="?status=scheduled" class="<?= $statusFilter==='scheduled' ? 'active':'' ?>">
        Ütemezett <span>(<?= $statusCounts['scheduled'] ?>)</span>
    </a>
    <a href="?status=trash"     class="<?= $statusFilter==='trash'     ? 'active':'' ?>">
        Kuka <span>(<?= $statusCounts['trash'] ?>)</span>
    </a>
</div>

<form method="POST" id="postsForm">
    <?= csrfField() ?>
    <div class="table-toolbar">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="bulk_action">
                <option value="">— Tömeges művelet —</option>
                <option value="publish">Közzététel</option>
                <option value="draft">Vázlat</option>
                <option value="trash">Kukába</option>
                <option value="delete">Végleges törlés</option>
            </select>
            <button type="submit" class="btn btn-secondary"
                    onclick="return confirmBulk()">Alkalmaz</button>
        </div>
        <div class="search-form">
            <input type="text" name="s" value="<?= e($search) ?>"
                   placeholder="Keresés bejegyzések között...">
            <button type="submit"
                    formaction="<?= ADMIN_URL ?>/posts.php"
                    formmethod="GET"
                    class="btn btn-secondary">Keresés</button>
            <?php if ($search): ?>
                <a href="?status=<?= e($statusFilter) ?>" class="btn btn-secondary">✕</a>
            <?php endif; ?>
        </div>
        <div class="table-info"><?= $total ?> bejegyzés</div>
    </div>

    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>Cím</th>
                    <th>Szerző</th>
                    <th>Kategóriák</th>
                    <th>Komment</th>
                    <th>Státusz</th>
                    <th>Dátum</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($posts)): ?>
                    <tr><td colspan="7" class="empty">Nincs találat.</td></tr>
                <?php else: ?>
                    <?php foreach ($posts as $post):
                        $cats = db()->query(
                            "SELECT c.name FROM categories c
                             JOIN post_categories pc ON c.id = pc.category_id
                             WHERE pc.post_id=?", [$post['id']]
                        );
                        $catNames = implode(', ', array_column($cats, 'name'));
                    ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="<?= $post['id'] ?>">
                            </td>
                            <td>
                                <a href="?action=edit&id=<?= $post['id'] ?>"
                                   class="row-title">
                                    <?= e($post['title']) ?>
                                </a>
                                <div class="row-actions">
                                    <a href="?action=edit&id=<?= $post['id'] ?>">Szerkesztés</a>
                                    <?php if ($post['status'] !== 'trash'): ?>
                                        |
                                        <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/"
                                           target="_blank">Megtekintés</a>
                                        |
                                        <a href="?action=delete&id=<?= $post['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="delete-link"
                                           onclick="return confirm('Kukába helyezi?')">Kuka</a>
                                    <?php else: ?>
                                        |
                                        <a href="?action=restore&id=<?= $post['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>">
                                            Visszaállítás
                                        </a>
                                        |
                                        <a href="?action=delete_permanent&id=<?= $post['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="delete-link"
                                           onclick="return confirm('Véglegesen törli?')">Végleges törlés</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= e($post['username']) ?></td>
                            <td><?= e($catNames ?: '—') ?></td>
                            <td><?= $post['comment_status'] ? '✅' : '🚫' ?></td>
                            <td>
                                <span class="badge badge-<?= $post['status'] ?>">
                                    <?php echo match($post['status']) {
                                        'published' => 'Közzétett',
                                        'draft'     => 'Vázlat',
                                        'scheduled' => 'Ütemezett',
                                        'trash'     => 'Kuka',
                                        default     => $post['status'],
                                    }; ?>
                                </span>
                            </td>
                            <td><?= formatDate($post['created_at'], 'Y.m.d') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</form>

<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?status=<?= e($statusFilter) ?>&s=<?= e($search) ?>&paged=<?= $i ?>"
               class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('input[name="ids[]"]')
        .forEach(cb => cb.checked = this.checked);
});
function confirmBulk() {
    const action  = document.querySelector('[name="bulk_action"]').value;
    const checked = document.querySelectorAll('input[name="ids[]"]:checked').length;
    if (!action)  { alert('Válassz műveletet!'); return false; }
    if (!checked) { alert('Jelölj ki legalább egy bejegyzést!'); return false; }
    if (action === 'delete') return confirm('Véglegesen törölsz ' + checked + ' bejegyzést?');
    return true;
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>