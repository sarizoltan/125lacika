<?php
$pageTitle = 'Felhasználók';
require_once __DIR__ . '/layout/header.php';

$action = $_GET['action'] ?? 'list';
$id     = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// ── TÖRLÉS ──────────────────────────────────────────────
if ($action === 'delete' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    if ($id === (int)$currentUser['id']) {
        setFlash('error', 'Saját magadat nem törölheted!');
        redirect(ADMIN_URL . '/users.php');
    }
    db()->execute("DELETE FROM users WHERE id=?", [$id]);
    setFlash('success', 'Felhasználó törölve.');
    redirect(ADMIN_URL . '/users.php');
}

// ── STÁTUSZ VÁLTÁS ───────────────────────────────────────
if ($action === 'toggle' && $id) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    if ($id === (int)$currentUser['id']) {
        setFlash('error', 'Saját magadat nem kapcsolhatod ki!');
        redirect(ADMIN_URL . '/users.php');
    }
    $user = db()->queryOne("SELECT status FROM users WHERE id=?", [$id]);
    $newStatus = $user['status'] ? 0 : 1;
    db()->execute("UPDATE users SET status=? WHERE id=?", [$newStatus, $id]);
    setFlash('success', $newStatus ? 'Felhasználó aktiválva.' : 'Felhasználó deaktiválva.');
    redirect(ADMIN_URL . '/users.php');
}

// ── MENTÉS (új + szerkesztés) ────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');

    $userId    = (int)($_POST['user_id'] ?? 0);
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName  = trim($_POST['last_name'] ?? '');
    $role      = $_POST['role'] ?? 'author';
    $bio       = trim($_POST['bio'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';
    $status    = isset($_POST['status']) ? 1 : 0;

    // Validáció
    $errors = [];
    if (empty($username)) $errors[] = 'A felhasználónév megadása kötelező.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Érvényes e-mail cím szükséges.';
    if (!$userId && empty($password)) $errors[] = 'Új felhasználónál a jelszó megadása kötelező.';
    if (!empty($password) && $password !== $password2) $errors[] = 'A két jelszó nem egyezik.';
    if (!empty($password) && strlen($password) < 6) $errors[] = 'A jelszónak legalább 6 karakter hosszúnak kell lennie.';

    // Egyedi username / email ellenőrzés
    $existUser = db()->queryOne(
        "SELECT id FROM users WHERE username=? AND id != ?", [$username, $userId]
    );
    if ($existUser) $errors[] = 'Ez a felhasználónév már foglalt.';

    $existEmail = db()->queryOne(
        "SELECT id FROM users WHERE email=? AND id != ?", [$email, $userId]
    );
    if ($existEmail) $errors[] = 'Ez az e-mail cím már használatban van.';

    if (!empty($errors)) {
        foreach ($errors as $err) setFlash('error', $err);
        redirect(ADMIN_URL . '/users.php?action=' . ($userId ? 'edit&id=' . $userId : 'new'));
    }

    // Avatar feltöltés
    $avatarPath = null;
    if (!empty($_FILES['avatar']['name'])) {
        require_once __DIR__ . '/../core/uploader.php';
        $result = Uploader::upload($_FILES['avatar'], 'image');
        if ($result['success']) {
            $avatarPath = UPLOAD_URL . $result['path'];
        }
    }

    if ($userId) {
        // Szerkesztés
        $sql    = "UPDATE users SET username=?, email=?, first_name=?, last_name=?, role=?, bio=?, status=?";
        $params = [$username, $email, $firstName, $lastName, $role, $bio, $status];

        if (!empty($password)) {
            $sql    .= ", password=?";
            $params[] = password_hash($password, PASSWORD_BCRYPT);
        }
        if ($avatarPath) {
            $sql    .= ", avatar=?";
            $params[] = $avatarPath;
        }
        $sql     .= " WHERE id=?";
        $params[] = $userId;
        db()->execute($sql, $params);
        setFlash('success', 'Felhasználó adatai mentve.');
    } else {
        // Új felhasználó
        $params = [
            $username, $email,
            password_hash($password, PASSWORD_BCRYPT),
            $role, $firstName, $lastName, $bio, $status
        ];
        $avatarSql = $avatarPath ? ", avatar" : "";
        $avatarVal = $avatarPath ? ", ?" : "";
        if ($avatarPath) $params[] = $avatarPath;

        db()->execute(
            "INSERT INTO users (username, email, password, role, first_name, last_name, bio, status $avatarSql)
             VALUES (?,?,?,?,?,?,?,? $avatarVal)",
            $params
        );
        setFlash('success', 'Felhasználó létrehozva.');
    }

    redirect(ADMIN_URL . '/users.php');
}

// ── SZERKESZTÉS / ÚJ ────────────────────────────────────
if ($action === 'edit' || $action === 'new') {
    $editUser = $id
        ? db()->queryOne("SELECT * FROM users WHERE id=?", [$id])
        : null;

    if ($id && !$editUser) {
        setFlash('error', 'A felhasználó nem található.');
        redirect(ADMIN_URL . '/users.php');
    }
    ?>

    <div class="page-header">
        <h2><?= $id ? 'Felhasználó szerkesztése' : 'Új felhasználó' ?></h2>
        <a href="<?= ADMIN_URL ?>/users.php" class="btn btn-secondary">← Vissza</a>
    </div>

    <div class="settings-form">
        <form method="POST" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="user_id" value="<?= $id ?>">

            <!-- Alapadatok -->
            <div class="settings-section">
                <h3>Alapadatok</h3>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label>Felhasználónév <span class="required">*</span></label>
                        <input type="text" name="username"
                               value="<?= e($editUser['username'] ?? '') ?>"
                               required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>E-mail cím <span class="required">*</span></label>
                        <input type="email" name="email"
                               value="<?= e($editUser['email'] ?? '') ?>"
                               required autocomplete="off">
                    </div>
                    <div class="form-group">
                        <label>Keresztnév</label>
                        <input type="text" name="first_name"
                               value="<?= e($editUser['first_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Vezetéknév</label>
                        <input type="text" name="last_name"
                               value="<?= e($editUser['last_name'] ?? '') ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label>Bemutatkozás / Bio</label>
                    <textarea name="bio" rows="3"><?= e($editUser['bio'] ?? '') ?></textarea>
                </div>
            </div>

            <!-- Szerepkör és státusz -->
            <div class="settings-section">
                <h3>Jogosultság</h3>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label>Szerepkör</label>
                        <select name="role">
                            <option value="admin"  <?= ($editUser['role'] ?? '') === 'admin'  ? 'selected':'' ?>>
                                Admin – teljes hozzáférés
                            </option>
                            <option value="editor" <?= ($editUser['role'] ?? '') === 'editor' ? 'selected':'' ?>>
                                Szerkesztő – tartalom kezelés
                            </option>
                            <option value="author" <?= ($editUser['role'] ?? 'author') === 'author' ? 'selected':'' ?>>
                                Szerző – saját bejegyzések
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Státusz</label>
                        <label class="checkbox-label" style="margin-top:8px;">
                            <input type="checkbox" name="status" value="1"
                                   <?= (!$id || ($editUser['status'] ?? 1)) ? 'checked':'' ?>>
                            Aktív felhasználó
                        </label>
                    </div>
                </div>

                <div class="role-info">
                    <div class="role-card" data-role="admin">
                        <strong>👑 Admin:</strong> Minden beállításhoz és tartalomhoz hozzáfér.
                    </div>
                    <div class="role-card" data-role="editor">
                        <strong>✏️ Szerkesztő:</strong> Összes bejegyzés, oldal, média, komment kezelése.
                    </div>
                    <div class="role-card" data-role="author">
                        <strong>📝 Szerző:</strong> Csak saját bejegyzések létrehozása és szerkesztése.
                    </div>
                </div>
            </div>

            <!-- Profilkép -->
            <div class="settings-section">
                <h3>Profilkép</h3>
                <div class="avatar-upload">
                    <div class="avatar-preview" id="avatarPreview">
                        <?php if (!empty($editUser['avatar'])): ?>
                            <img src="<?= e($editUser['avatar']) ?>" alt="">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?= strtoupper(substr($editUser['first_name'] ?? $editUser['username'] ?? 'U', 0, 1)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div>
                        <input type="file" name="avatar" id="avatarInput"
                               accept="image/*" style="display:none;">
                        <button type="button" class="btn btn-secondary"
                                onclick="document.getElementById('avatarInput').click()">
                            📷 Kép kiválasztása
                        </button>
                        <p class="help-text" style="margin-top:6px;">JPG, PNG – max. 2MB</p>
                    </div>
                </div>
            </div>

            <!-- Jelszó -->
            <div class="settings-section">
                <h3>Jelszó <?= $id ? '(hagyd üresen, ha nem változtatod)' : '' ?></h3>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                    <div class="form-group">
                        <label><?= $id ? 'Új jelszó' : 'Jelszó' ?> <?= !$id ? '<span class="required">*</span>' : '' ?></label>
                        <div class="password-wrap">
                            <input type="password" name="password" id="password1"
                                   autocomplete="new-password"
                                   <?= !$id ? 'required' : '' ?>>
                            <button type="button" class="password-toggle" data-target="password1">👁</button>
                        </div>
                        <div class="password-strength" id="passwordStrength" style="display:none;">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <span class="strength-label" id="strengthLabel"></span>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Jelszó megerősítése <?= !$id ? '<span class="required">*</span>' : '' ?></label>
                        <div class="password-wrap">
                            <input type="password" name="password2" id="password2"
                                   autocomplete="new-password"
                                   <?= !$id ? 'required' : '' ?>>
                            <button type="button" class="password-toggle" data-target="password2">👁</button>
                        </div>
                        <div class="password-match" id="passwordMatch"></div>
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:8px;">
                <button type="submit" class="btn btn-primary">
                    <?= $id ? '💾 Mentés' : '✅ Létrehozás' ?>
                </button>
                <a href="<?= ADMIN_URL ?>/users.php" class="btn btn-secondary">Mégse</a>
            </div>
        </form>
    </div>

    <script>
    // Avatar előnézet
    document.getElementById('avatarInput').addEventListener('change', function() {
        if (!this.files[0]) return;
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('avatarPreview').innerHTML =
                `<img src="${e.target.result}" alt="">`;
        };
        reader.readAsDataURL(this.files[0]);
    });

    // Jelszó megjelenítés
    document.querySelectorAll('.password-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const input = document.getElementById(this.dataset.target);
            input.type  = input.type === 'password' ? 'text' : 'password';
            this.textContent = input.type === 'password' ? '👁' : '🙈';
        });
    });

    // Jelszó erősség
    document.getElementById('password1').addEventListener('input', function() {
        const val      = this.value;
        const strength = document.getElementById('passwordStrength');
        const fill     = document.getElementById('strengthFill');
        const label    = document.getElementById('strengthLabel');

        if (!val) { strength.style.display = 'none'; return; }
        strength.style.display = 'block';

        let score = 0;
        if (val.length >= 6)  score++;
        if (val.length >= 10) score++;
        if (/[A-Z]/.test(val)) score++;
        if (/[0-9]/.test(val)) score++;
        if (/[^A-Za-z0-9]/.test(val)) score++;

        const levels = [
            { pct: '20%', color: '#d63638', text: 'Nagyon gyenge' },
            { pct: '40%', color: '#d63638', text: 'Gyenge' },
            { pct: '60%', color: '#dba617', text: 'Közepes' },
            { pct: '80%', color: '#00a32a', text: 'Erős' },
            { pct:'100%', color: '#00a32a', text: 'Nagyon erős' },
        ];
        const lvl = levels[Math.min(score, 4)];
        fill.style.width      = lvl.pct;
        fill.style.background = lvl.color;
        label.textContent     = lvl.text;
        label.style.color     = lvl.color;
    });

    // Jelszó egyezés
    document.getElementById('password2').addEventListener('input', function() {
        const match = document.getElementById('passwordMatch');
        const p1    = document.getElementById('password1').value;
        if (!this.value) { match.textContent = ''; return; }
        if (this.value === p1) {
            match.textContent  = '✓ A jelszavak egyeznek';
            match.style.color  = 'var(--success)';
        } else {
            match.textContent  = '✗ A jelszavak nem egyeznek';
            match.style.color  = 'var(--error)';
        }
    });
    </script>

    <?php
    require_once __DIR__ . '/layout/footer.php';
    exit;
}

// ── LISTA ────────────────────────────────────────────────
$search  = trim($_GET['s'] ?? '');
$role    = $_GET['role'] ?? 'all';
$page    = max(1, (int)($_GET['paged'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$where  = ['1=1'];
$params = [];

if ($role !== 'all') {
    $where[]  = "role = ?";
    $params[] = $role;
}
if ($search) {
    $where[]  = "(username LIKE ? OR email LIKE ? OR first_name LIKE ? OR last_name LIKE ?)";
    $params[] = '%'.$search.'%';
    $params[] = '%'.$search.'%';
    $params[] = '%'.$search.'%';
    $params[] = '%'.$search.'%';
}

$whereStr   = implode(' AND ', $where);
$total      = db()->queryOne("SELECT COUNT(*) as cnt FROM users WHERE $whereStr", $params)['cnt'];
$users      = db()->query(
    "SELECT * FROM users WHERE $whereStr ORDER BY created_at DESC LIMIT $perPage OFFSET $offset",
    $params
);
$totalPages = ceil($total / $perPage);

$roleCounts = [];
foreach (['admin','editor','author'] as $r) {
    $roleCounts[$r] = db()->queryOne("SELECT COUNT(*) as cnt FROM users WHERE role=?", [$r])['cnt'];
}
?>

<div class="page-header">
    <h2>Felhasználók</h2>
    <a href="<?= ADMIN_URL ?>/users.php?action=new" class="btn btn-primary">+ Új felhasználó</a>
</div>

<!-- Szerepkör szűrő -->
<div class="status-tabs">
    <a href="?role=all"    class="<?= $role==='all'    ? 'active':'' ?>">Összes <span>(<?= $total ?>)</span></a>
    <a href="?role=admin"  class="<?= $role==='admin'  ? 'active':'' ?>">Admin <span>(<?= $roleCounts['admin'] ?>)</span></a>
    <a href="?role=editor" class="<?= $role==='editor' ? 'active':'' ?>">Szerkesztő <span>(<?= $roleCounts['editor'] ?>)</span></a>
    <a href="?role=author" class="<?= $role==='author' ? 'active':'' ?>">Szerző <span>(<?= $roleCounts['author'] ?>)</span></a>
</div>

<!-- Kereső -->
<div class="table-toolbar">
    <form method="GET" class="search-form">
        <input type="hidden" name="role" value="<?= e($role) ?>">
        <input type="text" name="s" value="<?= e($search) ?>"
               placeholder="Keresés felhasználók között...">
        <button type="submit" class="btn btn-secondary">Keresés</button>
        <?php if ($search): ?>
            <a href="?role=<?= e($role) ?>" class="btn btn-secondary">✕</a>
        <?php endif; ?>
    </form>
    <div class="table-info"><?= $total ?> felhasználó</div>
</div>

<!-- Táblázat -->
<div class="table-wrapper">
    <table class="data-table">
        <thead>
            <tr>
                <th>Felhasználó</th>
                <th>E-mail</th>
                <th>Szerepkör</th>
                <th>Bejegyzések</th>
                <th>Státusz</th>
                <th>Regisztrált</th>
                <th>Műveletek</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($users)): ?>
                <tr><td colspan="7" class="empty">Nincs találat.</td></tr>
            <?php else: ?>
                <?php foreach ($users as $user):
                    $postCount = db()->queryOne(
                        "SELECT COUNT(*) as cnt FROM posts WHERE author_id=? AND type='post' AND status='published'",
                        [$user['id']]
                    )['cnt'];
                    $isCurrentUser = $user['id'] === $currentUser['id'];
                ?>
                    <tr>
                        <td>
                            <div class="user-row">
                                <div class="user-avatar-sm" style="<?= $user['status'] ? '' : 'opacity:0.5' ?>">
                                    <?php if ($user['avatar']): ?>
                                        <img src="<?= e($user['avatar']) ?>"
                                             style="width:100%;height:100%;object-fit:cover;border-radius:50%;">
                                    <?php else: ?>
                                        <?= strtoupper(substr($user['first_name'] ?: $user['username'], 0, 1)) ?>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <div class="user-fullname">
                                        <?= e($user['first_name'] ? $user['first_name'].' '.$user['last_name'] : $user['username']) ?>
                                        <?php if ($isCurrentUser): ?>
                                            <span class="you-badge">Te</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-username">@<?= e($user['username']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($user['email']) ?></td>
                        <td>
                            <span class="badge badge-<?= $user['role'] ?>">
                                <?php
                                $roleLabels = ['admin'=>'Admin','editor'=>'Szerkesztő','author'=>'Szerző'];
                                echo $roleLabels[$user['role']] ?? $user['role'];
                                ?>
                            </span>
                        </td>
                        <td>
                            <a href="<?= ADMIN_URL ?>/posts.php?author=<?= $user['id'] ?>">
                                <?= $postCount ?>
                            </a>
                        </td>
                        <td>
                            <?php if ($user['status']): ?>
                                <span class="badge badge-published">Aktív</span>
                            <?php else: ?>
                                <span class="badge badge-trash">Inaktív</span>
                            <?php endif; ?>
                        </td>
                        <td><?= formatDate($user['created_at'], 'Y.m.d') ?></td>
                        <td>
                            <div style="display:flex;gap:6px;align-items:center;">
                                <a href="?action=edit&id=<?= $user['id'] ?>"
                                   class="btn btn-secondary btn-sm">Szerkesztés</a>
                                <?php if (!$isCurrentUser): ?>
                                    <a href="?action=toggle&id=<?= $user['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                       class="btn btn-secondary btn-sm"
                                       title="<?= $user['status'] ? 'Deaktiválás' : 'Aktiválás' ?>">
                                        <?= $user['status'] ? '🔒' : '🔓' ?>
                                    </a>
                                    <a href="?action=delete&id=<?= $user['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Biztosan törli ezt a felhasználót?')">
                                        🗑️
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Lapozó -->
<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?role=<?= e($role) ?>&s=<?= e($search) ?>&paged=<?= $i ?>"
               class="<?= $i === $page ? 'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/layout/footer.php'; ?>