<?php
// ── POST feldolgozás ELŐBB – header.php ELŐTT ────────────
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();

$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Sablonok
$templates = [
    'default'       => 'Alapértelmezett',
    'full-width'    => 'Teljes szélesség',
    'sidebar-left'  => 'Bal oldalsáv',
    'sidebar-right' => 'Jobb oldalsáv',
    'landing'       => 'Landing oldal',
];

// ── TÖRLÉS ───────────────────────────────────────────────
if ($action === 'delete' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE posts SET status='trash' WHERE id=? AND type='page'", [$id]);
    setFlash('success', 'Oldal a kukába került.');
    redirect(ADMIN_URL . '/pages.php');
}

if ($action === 'restore' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE posts SET status='draft' WHERE id=? AND type='page'", [$id]);
    setFlash('success', 'Oldal visszaállítva.');
    redirect(ADMIN_URL . '/pages.php');
}

if ($action === 'delete_permanent' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("DELETE FROM posts WHERE id=? AND type='page'", [$id]);
    setFlash('success', 'Oldal véglegesen törölve.');
    redirect(ADMIN_URL . '/pages.php');
}

// ── MENTÉS ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');

    $pageId        = (int)($_POST['page_id'] ?? 0);
    $title         = trim($_POST['title'] ?? '');
    $slug          = trim($_POST['slug'] ?? '');
    $content       = $_POST['content'] ?? '';
    $excerpt       = trim($_POST['excerpt'] ?? '');
    $status        = $_POST['status'] ?? 'draft';
    $parentId      = (int)($_POST['parent_id'] ?? 0);
    $template      = $_POST['template'] ?? 'default';
    $metaTitle     = trim($_POST['meta_title'] ?? '');
    $metaDesc      = trim($_POST['meta_desc'] ?? '');
    $commentStatus = isset($_POST['comment_status']) ? 1 : 0;
    $featuredImage = (int)($_POST['featured_image'] ?? 0) ?: null;
    $publishedAt   = $_POST['published_at'] ?? null;

    // Validáció
    if (empty($title)) {
        setFlash('error', 'A cím megadása kötelező!');
        redirect(ADMIN_URL . '/pages.php?action=' . ($pageId ? 'edit&id=' . $pageId : 'new'));
    }

    // Slug generálás
    if (empty($slug)) $slug = slugify($title);
    $slug = uniqueSlug($slug, 'posts', $pageId ?: null);

    // Dátum
    if ($status === 'published' && !$publishedAt) {
        $publishedAt = date('Y-m-d H:i:s');
    } elseif ($publishedAt) {
        $publishedAt = date('Y-m-d H:i:s', strtotime($publishedAt));
    }

    if ($pageId) {
        // Frissítés
        db()->execute(
            "UPDATE posts SET
                title=?, slug=?, content=?, excerpt=?, status=?,
                parent_id=?, template=?, meta_title=?, meta_desc=?,
                comment_status=?, featured_image=?, published_at=?
             WHERE id=? AND type='page'",
            [
                $title, $slug, $content, $excerpt, $status,
                $parentId ?: null, $template, $metaTitle, $metaDesc,
                $commentStatus, $featuredImage, $publishedAt,
                $pageId
            ]
        );
        setFlash('success', 'Oldal mentve.');
        redirect(ADMIN_URL . '/pages.php?action=edit&id=' . $pageId);
    } else {
        // Létrehozás
        db()->execute(
            "INSERT INTO posts
                (title, slug, content, excerpt, type, status,
                 author_id, parent_id, template, meta_title, meta_desc,
                 comment_status, featured_image, published_at)
             VALUES (?,?,?,?,'page',?,?,?,?,?,?,?,?,?)",
            [
                $title, $slug, $content, $excerpt, $status,
                Auth::user()['id'], $parentId ?: null, $template,
                $metaTitle, $metaDesc, $commentStatus,
                $featuredImage, $publishedAt
            ]
        );
        $newId = db()->lastInsertId();
        setFlash('success', 'Oldal létrehozva.');
        redirect(ADMIN_URL . '/pages.php?action=edit&id=' . $newId);
    }
}

// ── SZERKESZTÉS / ÚJ ─────────────────────────────────────
if ($action === 'edit' || $action === 'new') {
    $page = ($action === 'edit' && $id)
        ? db()->queryOne("SELECT * FROM posts WHERE id=? AND type='page'", [$id])
        : null;

    if ($action === 'edit' && !$page) {
        setFlash('error', 'Az oldal nem található.');
        redirect(ADMIN_URL . '/pages.php');
    }

    $allPages = db()->query(
        "SELECT id, title, parent_id FROM posts
         WHERE type='page' AND status != 'trash'" .
        ($id ? " AND id != $id" : "") .
        " ORDER BY title"
    );

    $featuredMedia = null;
    if (!empty($page['featured_image'])) {
        $featuredMedia = db()->queryOne(
            "SELECT * FROM media WHERE id=?", [$page['featured_image']]
        );
    }

    // ── MOST jön a header ────────────────────────────────
    $pageTitle = ($page ? e($page['title']) : 'Új oldal');
    require_once __DIR__ . '/layout/header.php';
    require_once __DIR__ . '/layout/page-editor.php';
    require_once __DIR__ . '/layout/footer.php';
    exit;
}

// ── BULK MŰVELETEK ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $bulkAction = $_POST['bulk_action'];
    $ids        = array_map('intval', $_POST['ids'] ?? []);

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        switch ($bulkAction) {
            case 'trash':
                db()->execute(
                    "UPDATE posts SET status='trash' WHERE id IN ($placeholders) AND type='page'",
                    $ids
                );
                setFlash('success', count($ids) . ' oldal kukába helyezve.');
                break;
            case 'publish':
                db()->execute(
                    "UPDATE posts SET status='published', published_at=NOW()
                     WHERE id IN ($placeholders) AND type='page'",
                    $ids
                );
                setFlash('success', count($ids) . ' oldal közzétéve.');
                break;
            case 'delete':
                db()->execute(
                    "DELETE FROM posts WHERE id IN ($placeholders) AND type='page'",
                    $ids
                );
                setFlash('success', count($ids) . ' oldal véglegesen törölve.');
                break;
        }
    }
    redirect(ADMIN_URL . '/pages.php');
}

// ── LISTA ─────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'all';
$search       = trim($_GET['s'] ?? '');
$paged        = max(1, (int)($_GET['paged'] ?? 1));
$perPage      = 20;
$offset       = ($paged - 1) * $perPage;

$where  = ["p.type = 'page'"];
$params = [];

if ($statusFilter === 'trash') {
    $where[] = "p.status = 'trash'";
} elseif ($statusFilter !== 'all') {
    $where[] = "p.status = ?";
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

$pages = db()->query(
    "SELECT p.*, u.username,
            parent.title as parent_title
     FROM posts p
     LEFT JOIN users u ON p.author_id = u.id
     LEFT JOIN posts parent ON p.parent_id = parent.id
     WHERE $whereStr
     ORDER BY p.title ASC
     LIMIT $perPage OFFSET $offset",
    $params
);

// Státusz számok
$statusCounts = [];
foreach (['published','draft','scheduled','trash'] as $s) {
    $statusCounts[$s] = db()->queryOne(
        "SELECT COUNT(*) as cnt FROM posts WHERE type='page' AND status=?", [$s]
    )['cnt'];
}

// ── MOST jön a header ─────────────────────────────────────
$pageTitle = 'Oldalak';
require_once __DIR__ . '/layout/header.php';
?>

<div class="page-header">
    <h2>Oldalak</h2>
    <a href="<?= ADMIN_URL ?>/pages.php?action=new" class="btn btn-primary">+ Új oldal</a>
</div>

<!-- Státusz szűrő -->
<div class="status-tabs">
    <a href="?status=all"       class="<?= $statusFilter==='all'       ? 'active':'' ?>">
        Összes
    </a>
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

<!-- Toolbar -->
<form method="POST" id="pagesForm">
    <?= csrfField() ?>

    <div class="table-toolbar">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="bulk_action">
                <option value="">— Tömeges művelet —</option>
                <option value="publish">Közzététel</option>
                <option value="trash">Kukába</option>
                <option value="delete">Végleges törlés</option>
            </select>
            <button type="submit" class="btn btn-secondary"
                    onclick="return confirmBulk()">Alkalmaz</button>
        </div>
        <div class="search-form">
            <input type="text" name="s" value="<?= e($search) ?>"
                   placeholder="Oldalak keresése...">
            <button type="submit" formaction="<?= ADMIN_URL ?>/pages.php"
                    formmethod="GET" class="btn btn-secondary">Keresés</button>
            <?php if ($search): ?>
                <a href="?status=<?= e($statusFilter) ?>" class="btn btn-secondary">✕</a>
            <?php endif; ?>
        </div>
        <div class="table-info"><?= $total ?> oldal</div>
    </div>

    <!-- Táblázat -->
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>Cím</th>
                    <th>Szülő</th>
                    <th>Sablon</th>
                    <th>Szerző</th>
                    <th>Státusz</th>
                    <th>Dátum</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pages)): ?>
                    <tr><td colspan="7" class="empty">Nincs találat.</td></tr>
                <?php else: ?>
                    <?php foreach ($pages as $p): ?>
                        <tr>
                            <td>
                                <input type="checkbox" name="ids[]" value="<?= $p['id'] ?>">
                            </td>
                            <td>
                                <a href="?action=edit&id=<?= $p['id'] ?>"
                                   class="row-title">
                                    <?= e($p['title']) ?>
                                </a>
                                <div class="row-actions">
                                    <a href="?action=edit&id=<?= $p['id'] ?>">Szerkesztés</a>
                                    <?php if ($p['status'] !== 'trash'): ?>
                                        |
                                        <a href="<?= SITE_URL ?>/<?= e($p['slug']) ?>/"
                                           target="_blank">Megtekintés</a>
                                        |
                                        <a href="?action=delete&id=<?= $p['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="delete-link"
                                           onclick="return confirm('Kukába helyezi?')">Kuka</a>
                                    <?php else: ?>
                                        |
                                        <a href="?action=restore&id=<?= $p['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>">
                                            Visszaállítás
                                        </a>
                                        |
                                        <a href="?action=delete_permanent&id=<?= $p['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="delete-link"
                                           onclick="return confirm('Véglegesen törli?')">Végleges törlés</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td><?= $p['parent_title'] ? e($p['parent_title']) : '<span class="muted">—</span>' ?></td>
                            <td><?= e($templates[$p['template']] ?? $p['template'] ?: '—') ?></td>
                            <td><?= e($p['username']) ?></td>
                            <td>
                                <span class="badge badge-<?= $p['status'] ?>">
                                    <?php
                                    echo match($p['status']) {
                                        'published' => 'Közzétett',
                                        'draft'     => 'Vázlat',
                                        'scheduled' => 'Ütemezett',
                                        'trash'     => 'Kuka',
                                        default     => $p['status'],
                                    };
                                    ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;">
                                <?= formatDate($p['updated_at'], 'Y.m.d') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</form>

<!-- Lapozó -->
<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?status=<?= e($statusFilter) ?>&s=<?= e($search) ?>&paged=<?= $i ?>"
               class="<?= $i === $paged ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = this.checked);
});
function confirmBulk() {
    const action  = document.querySelector('[name="bulk_action"]').value;
    const checked = document.querySelectorAll('input[name="ids[]"]:checked').length;
    if (!action)  { alert('Válassz műveletet!'); return false; }
    if (!checked) { alert('Jelölj ki legalább egy oldalt!'); return false; }
    if (action === 'delete') return confirm('Véglegesen törölsz ' + checked + ' oldalt?');
    return true;
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>