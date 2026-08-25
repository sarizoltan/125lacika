<?php
$pageTitle = 'Hozzászólások';
require_once __DIR__ . '/layout/header.php';

$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ── STÁTUSZ VÁLTOZTATÁS ──────────────────────────────────
if ($action === 'approve' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE comments SET status='approved' WHERE id=?", [$id]);
    setFlash('success', 'Hozzászólás jóváhagyva.');
    redirect(ADMIN_URL . '/comments.php');
}

if ($action === 'spam' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE comments SET status='spam' WHERE id=?", [$id]);
    setFlash('success', 'Hozzászólás spamként jelölve.');
    redirect(ADMIN_URL . '/comments.php');
}

if ($action === 'trash' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE comments SET status='trash' WHERE id=?", [$id]);
    setFlash('success', 'Hozzászólás a kukába került.');
    redirect(ADMIN_URL . '/comments.php');
}

if ($action === 'restore' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("UPDATE comments SET status='approved' WHERE id=?", [$id]);
    setFlash('success', 'Hozzászólás visszaállítva.');
    redirect(ADMIN_URL . '/comments.php');
}

if ($action === 'delete' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("DELETE FROM comments WHERE id=?", [$id]);
    setFlash('success', 'Hozzászólás véglegesen törölve.');
    redirect(ADMIN_URL . '/comments.php');
}

// ── BULK MŰVELETEK ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $bulkAction = $_POST['bulk_action'];
    $ids        = array_map('intval', $_POST['ids'] ?? []);

    if (!empty($ids)) {
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        switch ($bulkAction) {
            case 'approve':
                db()->execute("UPDATE comments SET status='approved' WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' hozzászólás jóváhagyva.');
                break;
            case 'spam':
                db()->execute("UPDATE comments SET status='spam' WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' hozzászólás spamként jelölve.');
                break;
            case 'trash':
                db()->execute("UPDATE comments SET status='trash' WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' hozzászólás kukába helyezve.');
                break;
            case 'delete':
                db()->execute("DELETE FROM comments WHERE id IN ($placeholders)", $ids);
                setFlash('success', count($ids) . ' hozzászólás véglegesen törölve.');
                break;
        }
    }
    redirect(ADMIN_URL . '/comments.php');
}

// ── SZERKESZTÉS MENTÉS ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_comment'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $commentId   = (int)($_POST['comment_id'] ?? 0);
    $authorName  = trim($_POST['author_name'] ?? '');
    $authorEmail = trim($_POST['author_email'] ?? '');
    $content     = trim($_POST['content'] ?? '');
    $status      = $_POST['status'] ?? 'pending';

    if ($commentId && $content) {
        db()->execute(
            "UPDATE comments SET author_name=?, author_email=?, content=?, status=? WHERE id=?",
            [$authorName, $authorEmail, $content, $status, $commentId]
        );
        setFlash('success', 'Hozzászólás mentve.');
    }
    redirect(ADMIN_URL . '/comments.php');
}

// ── LISTA ────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'all';
$search       = trim($_GET['s'] ?? '');
$postFilter   = (int)($_GET['post_id'] ?? 0);
$page         = max(1, (int)($_GET['paged'] ?? 1));
$perPage      = 20;
$offset       = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($statusFilter !== 'all') {
    $where[]  = "c.status = ?";
    $params[] = $statusFilter;
} else {
    $where[] = "c.status != 'trash'";
}

if ($search) {
    $where[]  = "(c.author_name LIKE ? OR c.author_email LIKE ? OR c.content LIKE ?)";
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
    $params[] = '%' . $search . '%';
}

if ($postFilter) {
    $where[]  = "c.post_id = ?";
    $params[] = $postFilter;
}

$whereStr = implode(' AND ', $where);

$total    = db()->queryOne(
    "SELECT COUNT(*) as cnt FROM comments c WHERE $whereStr", $params
)['cnt'];

$comments = db()->query(
    "SELECT c.*, p.title as post_title, p.id as post_id
     FROM comments c
     LEFT JOIN posts p ON c.post_id = p.id
     WHERE $whereStr
     ORDER BY c.created_at DESC
     LIMIT $perPage OFFSET $offset",
    $params
);

$totalPages = ceil($total / $perPage);

// Státusz számok
$statusCounts = [];
foreach (['approved', 'pending', 'spam', 'trash'] as $s) {
    $statusCounts[$s] = db()->queryOne(
        "SELECT COUNT(*) as cnt FROM comments WHERE status=?", [$s]
    )['cnt'];
}

// Szerkesztendő komment
$editComment = null;
if ($action === 'edit' && $id) {
    $editComment = db()->queryOne(
        "SELECT c.*, p.title as post_title FROM comments c
         LEFT JOIN posts p ON c.post_id = p.id
         WHERE c.id=?", [$id]
    );
}
?>

<div class="page-header">
    <h2>Hozzászólások</h2>
    <div class="header-actions">
        <?php if ($postFilter): ?>
            <a href="<?= ADMIN_URL ?>/comments.php" class="btn btn-secondary">✕ Szűrő törlése</a>
        <?php endif; ?>
    </div>
</div>

<!-- Szerkesztő panel -->
<?php if ($editComment): ?>
    <div class="settings-form" style="margin-bottom:20px;">
        <h3 style="margin-bottom:16px;">Hozzászólás szerkesztése</h3>
        <form method="POST">
            <?= csrfField() ?>
            <input type="hidden" name="edit_comment" value="1">
            <input type="hidden" name="comment_id" value="<?= $editComment['id'] ?>">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Szerző neve</label>
                    <input type="text" name="author_name" value="<?= e($editComment['author_name']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Szerző e-mail</label>
                    <input type="email" name="author_email" value="<?= e($editComment['author_email']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Bejegyzés</label>
                <input type="text" value="<?= e($editComment['post_title']) ?>" disabled>
            </div>

            <div class="form-group">
                <label>Hozzászólás tartalma</label>
                <textarea name="content" rows="5" required><?= e($editComment['content']) ?></textarea>
            </div>

            <div class="form-group">
                <label>Státusz</label>
                <select name="status">
                    <option value="approved" <?= $editComment['status']==='approved' ? 'selected':'' ?>>Jóváhagyott</option>
                    <option value="pending"  <?= $editComment['status']==='pending'  ? 'selected':'' ?>>Függőben</option>
                    <option value="spam"     <?= $editComment['status']==='spam'     ? 'selected':'' ?>>Spam</option>
                </select>
            </div>

            <div style="display:flex;gap:8px;">
                <button type="submit" class="btn btn-primary">💾 Mentés</button>
                <a href="<?= ADMIN_URL ?>/comments.php" class="btn btn-secondary">Mégse</a>
            </div>
        </form>
    </div>
<?php endif; ?>

<!-- Státusz szűrő -->
<div class="status-tabs">
    <a href="?status=all"      class="<?= $statusFilter==='all'      ? 'active':'' ?>">
        Összes
    </a>
    <a href="?status=approved" class="<?= $statusFilter==='approved' ? 'active':'' ?>">
        Jóváhagyott <span>(<?= $statusCounts['approved'] ?>)</span>
    </a>
    <a href="?status=pending"  class="<?= $statusFilter==='pending'  ? 'active':'' ?>">
        Függőben
        <?php if ($statusCounts['pending'] > 0): ?>
            <span class="pending-badge"><?= $statusCounts['pending'] ?></span>
        <?php endif; ?>
    </a>
    <a href="?status=spam"     class="<?= $statusFilter==='spam'     ? 'active':'' ?>">
        Spam <span>(<?= $statusCounts['spam'] ?>)</span>
    </a>
    <a href="?status=trash"    class="<?= $statusFilter==='trash'    ? 'active':'' ?>">
        Kuka <span>(<?= $statusCounts['trash'] ?>)</span>
    </a>
</div>

<!-- Bulk + kereső -->
<form method="POST" id="commentsForm">
    <?= csrfField() ?>

    <div class="table-toolbar">
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <select name="bulk_action" id="bulkAction">
                <option value="">— Tömeges művelet —</option>
                <option value="approve">Jóváhagyás</option>
                <option value="spam">Spam jelölés</option>
                <option value="trash">Kukába</option>
                <option value="delete">Végleges törlés</option>
            </select>
            <button type="submit" class="btn btn-secondary"
                    onclick="return confirmBulk()">Alkalmaz</button>
        </div>

        <div class="search-form">
            <input type="text" name="s" value="<?= e($search) ?>"
                   placeholder="Keresés hozzászólások között...">
            <button type="submit" formaction="<?= ADMIN_URL ?>/comments.php"
                    formmethod="GET" class="btn btn-secondary">Keresés</button>
            <?php if ($search): ?>
                <a href="?status=<?= e($statusFilter) ?>" class="btn btn-secondary">✕</a>
            <?php endif; ?>
        </div>

        <div class="table-info"><?= $total ?> hozzászólás</div>
    </div>

    <!-- Táblázat -->
    <div class="table-wrapper">
        <table class="data-table">
            <thead>
                <tr>
                    <th><input type="checkbox" id="selectAll"></th>
                    <th>Szerző</th>
                    <th>Hozzászólás</th>
                    <th>Bejegyzés</th>
                    <th>Státusz</th>
                    <th>Dátum</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($comments)): ?>
                    <tr><td colspan="6" class="empty">Nincs hozzászólás.</td></tr>
                <?php else: ?>
                    <?php foreach ($comments as $comment): ?>
                        <tr class="comment-row <?= $comment['status'] === 'pending' ? 'comment-pending' : '' ?>">
                            <td>
                                <input type="checkbox" name="ids[]" value="<?= $comment['id'] ?>">
                            </td>
                            <td>
                                <div class="comment-author">
                                    <div class="user-avatar-sm">
                                        <?= strtoupper(substr($comment['author_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <div class="comment-author-name"><?= e($comment['author_name']) ?></div>
                                        <div class="comment-author-email"><?= e($comment['author_email']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="comment-text">
                                    <?= e(mb_substr($comment['content'], 0, 120)) ?>
                                    <?= mb_strlen($comment['content']) > 120 ? '...' : '' ?>
                                </div>
                                <div class="row-actions">
                                    <?php if ($comment['status'] !== 'approved'): ?>
                                        <a href="?action=approve&id=<?= $comment['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="approve-link">✓ Jóváhagyás</a> |
                                    <?php endif; ?>
                                    <a href="?action=edit&id=<?= $comment['id'] ?>">Szerkesztés</a>
                                    <?php if ($comment['status'] !== 'spam'): ?>
                                        |
                                        <a href="?action=spam&id=<?= $comment['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="spam-link">Spam</a>
                                    <?php endif; ?>
                                    <?php if ($comment['status'] !== 'trash'): ?>
                                        |
                                        <a href="?action=trash&id=<?= $comment['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="delete-link"
                                           onclick="return confirm('Kukába helyezi?')">Kuka</a>
                                    <?php else: ?>
                                        |
                                        <a href="?action=restore&id=<?= $comment['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>">Visszaállítás</a>
                                        |
                                        <a href="?action=delete&id=<?= $comment['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                           class="delete-link"
                                           onclick="return confirm('Véglegesen törli?')">Végleges törlés</a>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <a href="<?= ADMIN_URL ?>/comments.php?post_id=<?= $comment['post_id'] ?>">
                                    <?= e(mb_substr($comment['post_title'] ?? '—', 0, 40)) ?>
                                </a>
                            </td>
                            <td>
                                <span class="badge badge-<?= $comment['status'] ?>">
                                    <?php
                                    $statusLabels = [
                                        'approved' => 'Jóváhagyott',
                                        'pending'  => 'Függőben',
                                        'spam'     => 'Spam',
                                        'trash'    => 'Kuka',
                                    ];
                                    echo $statusLabels[$comment['status']] ?? $comment['status'];
                                    ?>
                                </span>
                            </td>
                            <td style="white-space:nowrap;">
                                <?= formatDate($comment['created_at'], 'Y.m.d H:i') ?>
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
               class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<script>
// Összes kijelölése
document.getElementById('selectAll').addEventListener('change', function() {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = this.checked);
});

// Bulk confirm
function confirmBulk() {
    const action  = document.getElementById('bulkAction').value;
    const checked = document.querySelectorAll('input[name="ids[]"]:checked').length;

    if (!action) {
        alert('Válassz egy műveletet!');
        return false;
    }
    if (checked === 0) {
        alert('Jelölj ki legalább egy hozzászólást!');
        return false;
    }
    if (action === 'delete') {
        return confirm(`Biztosan véglegesen törölsz ${checked} hozzászólást?`);
    }
    return true;
}
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>