<?php
$pageTitle = 'Menük';
require_once __DIR__ . '/layout/header.php';

$action = $_GET['action'] ?? 'list';
$menuId = isset($_GET['menu_id']) ? (int)$_GET['menu_id'] : 0;

// ── MENÜ TÖRLÉS ──────────────────────────────────────────
if ($action === 'delete_menu' && $menuId) {
    Auth::verifyCsrf($_GET['csrf_token'] ?? '');
    db()->execute("DELETE FROM menu_items WHERE menu_id=?", [$menuId]);
    db()->execute("DELETE FROM menus WHERE id=?", [$menuId]);
    setFlash('success', 'Menü törölve.');
    redirect(ADMIN_URL . '/menus.php');
}

// ── ÚJ MENÜ LÉTREHOZÁS ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_menu'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $name     = trim($_POST['menu_name'] ?? '');
    $location = trim($_POST['menu_location'] ?? '');
    if ($name) {
        db()->execute(
            "INSERT INTO menus (name, location) VALUES (?,?)",
            [$name, $location]
        );
        $menuId = db()->lastInsertId();
        setFlash('success', 'Menü létrehozva.');
        redirect(ADMIN_URL . '/menus.php?action=edit&menu_id=' . $menuId);
    }
}

// ── MENÜ MENTÉS (elemek) ─────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_menu'])) {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');
    $menuId   = (int)($_POST['menu_id'] ?? 0);
    $menuName = trim($_POST['menu_name'] ?? '');
    $location = trim($_POST['menu_location'] ?? '');
    $items    = $_POST['items'] ?? [];

    if ($menuId) {
        // Menü alapadatok
        db()->execute(
            "UPDATE menus SET name=?, location=? WHERE id=?",
            [$menuName, $location, $menuId]
        );

        // Elemek törlése majd újra mentés
        db()->execute("DELETE FROM menu_items WHERE menu_id=?", [$menuId]);

        foreach ($items as $order => $item) {
            if (empty($item['title'])) continue;
            db()->execute(
                "INSERT INTO menu_items (menu_id, parent_id, title, url, type, ref_id, `order`)
                 VALUES (?,?,?,?,?,?,?)",
                [
                    $menuId,
                    !empty($item['parent_id']) ? (int)$item['parent_id'] : null,
                    $item['title'],
                    $item['url'] ?? '',
                    $item['type'] ?? 'custom',
                    !empty($item['ref_id']) ? (int)$item['ref_id'] : null,
                    $order,
                ]
            );
        }
        setFlash('success', 'Menü mentve.');
        redirect(ADMIN_URL . '/menus.php?action=edit&menu_id=' . $menuId);
    }
}

// ── SZERKESZTÉS ──────────────────────────────────────────
if ($action === 'edit' && $menuId) {
    $menu = db()->queryOne("SELECT * FROM menus WHERE id=?", [$menuId]);
    if (!$menu) {
        setFlash('error', 'A menü nem található.');
        redirect(ADMIN_URL . '/menus.php');
    }

    $menuItems = db()->query(
        "SELECT * FROM menu_items WHERE menu_id=? ORDER BY `order` ASC", [$menuId]
    );

    // Hozzáadható elemek
    $allPages = db()->query(
        "SELECT id, title, slug FROM posts WHERE type='page' AND status='published' ORDER BY title"
    );
    $allPosts = db()->query(
        "SELECT id, title, slug FROM posts WHERE type='post' AND status='published' ORDER BY title LIMIT 50"
    );
    $allCategories = db()->query("SELECT id, name, slug FROM categories ORDER BY name");

    // Összes menü a helyszín listához
    $allMenus = db()->query("SELECT * FROM menus ORDER BY id");

    $menuLocations = [
        ''          => '— Nincs hely megadva —',
        'primary'   => 'Főmenü (header)',
        'footer'    => 'Lábléc menü',
        'sidebar'   => 'Oldalsáv menü',
        'mobile'    => 'Mobil menü',
    ];
    ?>

    <div class="page-header">
        <h2>Menü szerkesztése: <?= e($menu['name']) ?></h2>
        <div class="header-actions">
            <a href="<?= ADMIN_URL ?>/menus.php" class="btn btn-secondary">← Vissza</a>
            <a href="?action=delete_menu&menu_id=<?= $menuId ?>&csrf_token=<?= Auth::csrfToken() ?>"
               class="btn btn-danger"
               onclick="return confirm('Biztosan törli ezt a menüt?')">🗑️ Menü törlése</a>
        </div>
    </div>

    <form method="POST" id="menuForm">
        <?= csrfField() ?>
        <input type="hidden" name="save_menu" value="1">
        <input type="hidden" name="menu_id"   value="<?= $menuId ?>">

        <div class="menu-layout">

            <!-- BAL – elemek hozzáadása -->
            <div class="menu-add-panel">

                <!-- Menü neve -->
                <div class="meta-box" style="margin-bottom:16px;">
                    <div class="meta-box-header"><h4>Menü beállítások</h4></div>
                    <div class="meta-box-body">
                        <div class="form-group">
                            <label>Menü neve</label>
                            <input type="text" name="menu_name"
                                   value="<?= e($menu['name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Megjelenési helyszín</label>
                            <select name="menu_location">
                                <?php foreach ($menuLocations as $val => $label): ?>
                                    <option value="<?= e($val) ?>"
                                        <?= $menu['location'] === $val ? 'selected':'' ?>>
                                        <?= e($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Egyéni link -->
                <div class="meta-box add-item-box">
                    <div class="meta-box-header">
                        <h4>Egyéni hivatkozás</h4>
                        <button type="button" class="meta-box-toggle add-box-toggle">+</button>
                    </div>
                    <div class="meta-box-body add-box-body" style="display:none;">
                        <div class="form-group">
                            <label>URL</label>
                            <input type="text" id="customUrl" placeholder="https://">
                        </div>
                        <div class="form-group">
                            <label>Megjelenített szöveg</label>
                            <input type="text" id="customTitle" placeholder="Pl.: Kapcsolat">
                        </div>
                        <button type="button" class="btn btn-secondary btn-full"
                                id="addCustomLink">Hozzáadás a menühöz</button>
                    </div>
                </div>

                <!-- Oldalak -->
                <div class="meta-box add-item-box">
                    <div class="meta-box-header">
                        <h4>Oldalak</h4>
                        <button type="button" class="meta-box-toggle add-box-toggle">+</button>
                    </div>
                    <div class="meta-box-body add-box-body" style="display:none;">
                        <div class="add-item-list">
                            <?php foreach ($allPages as $p): ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" class="add-item-check"
                                           data-title="<?= e($p['title']) ?>"
                                           data-url="/<?= e($p['slug']) ?>/"
                                           data-type="page"
                                           data-ref="<?= $p['id'] ?>">
                                    <?= e($p['title']) ?>
                                </label>
                            <?php endforeach; ?>
                            <?php if (empty($allPages)): ?>
                                <p class="muted">Nincs közzétett oldal.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-secondary btn-full add-checked-btn"
                                data-source="page">Kijelöltek hozzáadása</button>
                    </div>
                </div>

                <!-- Bejegyzések -->
                <div class="meta-box add-item-box">
                    <div class="meta-box-header">
                        <h4>Bejegyzések</h4>
                        <button type="button" class="meta-box-toggle add-box-toggle">+</button>
                    </div>
                    <div class="meta-box-body add-box-body" style="display:none;">
                        <div class="add-item-list">
                            <?php foreach ($allPosts as $p): ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" class="add-item-check"
                                           data-title="<?= e($p['title']) ?>"
                                           data-url="/<?= e($p['slug']) ?>/"
                                           data-type="post"
                                           data-ref="<?= $p['id'] ?>">
                                    <?= e(mb_substr($p['title'], 0, 50)) ?>
                                </label>
                            <?php endforeach; ?>
                            <?php if (empty($allPosts)): ?>
                                <p class="muted">Nincs közzétett bejegyzés.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-secondary btn-full add-checked-btn"
                                data-source="post">Kijelöltek hozzáadása</button>
                    </div>
                </div>

                <!-- Kategóriák -->
                <div class="meta-box add-item-box">
                    <div class="meta-box-header">
                        <h4>Kategóriák</h4>
                        <button type="button" class="meta-box-toggle add-box-toggle">+</button>
                    </div>
                    <div class="meta-box-body add-box-body" style="display:none;">
                        <div class="add-item-list">
                            <?php foreach ($allCategories as $c): ?>
                                <label class="checkbox-label">
                                    <input type="checkbox" class="add-item-check"
                                           data-title="<?= e($c['name']) ?>"
                                           data-url="/kategoria/<?= e($c['slug']) ?>/"
                                           data-type="category"
                                           data-ref="<?= $c['id'] ?>">
                                    <?= e($c['name']) ?>
                                </label>
                            <?php endforeach; ?>
                            <?php if (empty($allCategories)): ?>
                                <p class="muted">Nincs kategória.</p>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-secondary btn-full add-checked-btn"
                                data-source="category">Kijelöltek hozzáadása</button>
                    </div>
                </div>

            </div>

            <!-- JOBB – menü struktúra -->
            <div class="menu-structure-panel">
                <div class="menu-structure-header">
                    <h4>Menü struktúra</h4>
                    <span class="menu-structure-hint">Húzd át az elemeket a sorrend megváltoztatásához</span>
                </div>

                <div class="menu-items-list" id="menuItemsList">
                    <?php if (empty($menuItems)): ?>
                        <div class="menu-empty" id="menuEmpty">
                            Még nincs elem a menüben. Adj hozzá elemeket a bal oldali panelből!
                        </div>
                    <?php else: ?>
                        <?php foreach ($menuItems as $item): ?>
                            <div class="menu-item-block <?= $item['parent_id'] ? 'is-child' : '' ?>"
                                 data-id="<?= $item['id'] ?>">
                                <div class="menu-item-bar">
                                    <span class="menu-drag-handle">⠿</span>
                                    <span class="menu-item-name"><?= e($item['title']) ?></span>
                                    <span class="menu-item-type-badge"><?= e($item['type']) ?></span>
                                    <div class="menu-item-actions">
                                        <button type="button" class="menu-edit-btn">▼</button>
                                        <button type="button" class="menu-remove-btn">✕</button>
                                    </div>
                                </div>
                                <div class="menu-item-edit" style="display:none;">
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                        <div class="form-group">
                                            <label>Megjelenített szöveg</label>
                                            <input type="text" name="items[<?= $item['order'] ?>][title]"
                                                   value="<?= e($item['title']) ?>">
                                        </div>
                                        <div class="form-group">
                                            <label>URL</label>
                                            <input type="text" name="items[<?= $item['order'] ?>][url]"
                                                   value="<?= e($item['url']) ?>">
                                        </div>
                                    </div>
                                    <input type="hidden" name="items[<?= $item['order'] ?>][type]"
                                           value="<?= e($item['type']) ?>">
                                    <input type="hidden" name="items[<?= $item['order'] ?>][ref_id]"
                                           value="<?= $item['ref_id'] ?>">
                                    <input type="hidden" name="items[<?= $item['order'] ?>][parent_id]"
                                           class="parent-id-input"
                                           value="<?= $item['parent_id'] ?? '' ?>">
                                    <div style="display:flex;gap:8px;margin-top:4px;">
                                        <button type="button" class="btn btn-secondary btn-sm make-child-btn">
                                            → Almenü (behúzás)
                                        </button>
                                        <button type="button" class="btn btn-secondary btn-sm make-top-btn">
                                            ← Főszint
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="menu-save-bar">
                    <button type="submit" class="btn btn-primary">💾 Menü mentése</button>
                </div>
            </div>

        </div>
    </form>

    <script>
    let itemCounter = <?= count($menuItems) ?>;

    // ── Panel nyitás/zárás ────────────────────────────────
    document.querySelectorAll('.add-box-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const body = this.closest('.meta-box').querySelector('.add-box-body');
            const open = body.style.display !== 'none';
            body.style.display = open ? 'none' : 'block';
            this.textContent   = open ? '+' : '−';
        });
    });

    // ── Egyéni link hozzáadás ─────────────────────────────
    document.getElementById('addCustomLink').addEventListener('click', function() {
        const url   = document.getElementById('customUrl').value.trim();
        const title = document.getElementById('customTitle').value.trim();
        if (!title) { alert('A szöveg megadása kötelező!'); return; }
        addMenuItem({ title, url: url || '#', type: 'custom', ref_id: '' });
        document.getElementById('customUrl').value   = '';
        document.getElementById('customTitle').value = '';
    });

    // ── Checkboxos hozzáadás ─────────────────────────────
    document.querySelectorAll('.add-checked-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const checks = this.closest('.meta-box-body').querySelectorAll('.add-item-check:checked');
            checks.forEach(cb => {
                addMenuItem({
                    title:  cb.dataset.title,
                    url:    cb.dataset.url,
                    type:   cb.dataset.type,
                    ref_id: cb.dataset.ref,
                });
                cb.checked = false;
            });
        });
    });

    // ── Elem hozzáadás ────────────────────────────────────
    function addMenuItem(data) {
        const list  = document.getElementById('menuItemsList');
        const empty = document.getElementById('menuEmpty');
        if (empty) empty.remove();

        const idx  = itemCounter++;
        const div  = document.createElement('div');
        div.className = 'menu-item-block';
        div.dataset.id = 'new_' + idx;

        div.innerHTML = `
            <div class="menu-item-bar">
                <span class="menu-drag-handle">⠿</span>
                <span class="menu-item-name">${escHtml(data.title)}</span>
                <span class="menu-item-type-badge">${escHtml(data.type)}</span>
                <div class="menu-item-actions">
                    <button type="button" class="menu-edit-btn">▼</button>
                    <button type="button" class="menu-remove-btn">✕</button>
                </div>
            </div>
            <div class="menu-item-edit" style="display:none;">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="form-group">
                        <label>Megjelenített szöveg</label>
                        <input type="text" name="items[${idx}][title]" value="${escHtml(data.title)}">
                    </div>
                    <div class="form-group">
                        <label>URL</label>
                        <input type="text" name="items[${idx}][url]" value="${escHtml(data.url)}">
                    </div>
                </div>
                <input type="hidden" name="items[${idx}][type]"      value="${escHtml(data.type)}">
                <input type="hidden" name="items[${idx}][ref_id]"    value="${escHtml(data.ref_id)}">
                <input type="hidden" name="items[${idx}][parent_id]" class="parent-id-input" value="">
                <div style="display:flex;gap:8px;margin-top:4px;">
                    <button type="button" class="btn btn-secondary btn-sm make-child-btn">→ Almenü</button>
                    <button type="button" class="btn btn-secondary btn-sm make-top-btn">← Főszint</button>
                </div>
            </div>`;

        list.appendChild(div);
        bindItemEvents(div);

        // Névfrissítés title inputra
        div.querySelector('[name$="[title]"]').addEventListener('input', function() {
            div.querySelector('.menu-item-name').textContent = this.value;
        });
    }

    // ── Esemény kötés meglévő + új elemekre ─────────────
    function bindItemEvents(el) {
        // Szerkesztés toggle
        el.querySelector('.menu-edit-btn').addEventListener('click', function() {
            const edit = el.querySelector('.menu-item-edit');
            const open = edit.style.display !== 'none';
            edit.style.display   = open ? 'none' : 'block';
            this.textContent     = open ? '▼' : '▲';
        });

        // Eltávolítás
        el.querySelector('.menu-remove-btn').addEventListener('click', function() {
            el.remove();
            if (!document.querySelector('.menu-item-block')) {
                const list = document.getElementById('menuItemsList');
                list.innerHTML = '<div class="menu-empty" id="menuEmpty">Még nincs elem a menüben.</div>';
            }
        });

        // Almenü / főszint
        el.querySelector('.make-child-btn')?.addEventListener('click', function() {
            el.classList.add('is-child');
            const prev = el.previousElementSibling;
            if (prev && prev.dataset.id) {
                el.querySelector('.parent-id-input').value = prev.dataset.id;
            }
        });
        el.querySelector('.make-top-btn')?.addEventListener('click', function() {
            el.classList.remove('is-child');
            el.querySelector('.parent-id-input').value = '';
        });
    }

    // Meglévő elemek eseményei
    document.querySelectorAll('.menu-item-block').forEach(bindItemEvents);

    // Névfrissítés meglévőkre
    document.querySelectorAll('.menu-item-block').forEach(block => {
        const input = block.querySelector('[name$="[title]"]');
        if (input) {
            input.addEventListener('input', function() {
                block.querySelector('.menu-item-name').textContent = this.value;
            });
        }
    });

    // ── Drag & Drop sorrend ───────────────────────────────
    const list = document.getElementById('menuItemsList');
    let dragEl  = null;

    list.addEventListener('dragstart', e => {
        dragEl = e.target.closest('.menu-item-block');
        if (dragEl) {
            dragEl.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
        }
    });
    list.addEventListener('dragend', () => {
        if (dragEl) dragEl.classList.remove('dragging');
        dragEl = null;
        document.querySelectorAll('.drag-over-item').forEach(el => el.classList.remove('drag-over-item'));
        reindexItems();
    });
    list.addEventListener('dragover', e => {
        e.preventDefault();
        const target = e.target.closest('.menu-item-block');
        if (target && target !== dragEl) {
            document.querySelectorAll('.drag-over-item').forEach(el => el.classList.remove('drag-over-item'));
            target.classList.add('drag-over-item');
            const rect = target.getBoundingClientRect();
            const mid  = rect.top + rect.height / 2;
            if (e.clientY < mid) {
                list.insertBefore(dragEl, target);
            } else {
                list.insertBefore(dragEl, target.nextSibling);
            }
        }
    });

    // Draggable attribútum
    document.querySelectorAll('.menu-item-block').forEach(el => el.setAttribute('draggable', 'true'));
    const observer = new MutationObserver(mutations => {
        mutations.forEach(m => m.addedNodes.forEach(n => {
            if (n.classList?.contains('menu-item-block')) n.setAttribute('draggable', 'true');
        }));
    });
    observer.observe(list, { childList: true });

    // ── Index újraszámolás mentés előtt ──────────────────
    function reindexItems() {
        document.querySelectorAll('.menu-item-block').forEach((block, idx) => {
            block.querySelectorAll('[name^="items["]').forEach(input => {
                input.name = input.name.replace(/items\[\d+\]/, `items[${idx}]`);
            });
        });
    }

    document.getElementById('menuForm').addEventListener('submit', reindexItems);

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g,'&amp;').replace(/</g,'&lt;')
            .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    </script>

    <?php
    require_once __DIR__ . '/layout/footer.php';
    exit;
}

// ── MENÜK LISTÁJA ────────────────────────────────────────
$menus = db()->query(
    "SELECT m.*, COUNT(mi.id) as item_count
     FROM menus m
     LEFT JOIN menu_items mi ON m.id = mi.menu_id
     GROUP BY m.id
     ORDER BY m.id DESC"
);

$menuLocations = [
    'primary' => 'Főmenü (header)',
    'footer'  => 'Lábléc menü',
    'sidebar' => 'Oldalsáv menü',
    'mobile'  => 'Mobil menü',
];
?>

<div class="page-header">
    <h2>Menük</h2>
</div>

<div class="menu-list-layout">

    <!-- Meglévő menük -->
    <div class="menus-list-panel">
        <div class="meta-box">
            <div class="meta-box-header"><h4>Meglévő menük</h4></div>
            <div class="meta-box-body" style="padding:0;">
                <?php if (empty($menus)): ?>
                    <p class="empty">Még nincs menü. Hozz létre egyet!</p>
                <?php else: ?>
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Menü neve</th>
                                <th>Helyszín</th>
                                <th>Elemek</th>
                                <th>Műveletek</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($menus as $menu): ?>
                                <tr>
                                    <td>
                                        <a href="?action=edit&menu_id=<?= $menu['id'] ?>"
                                           class="row-title">
                                            <?= e($menu['name']) ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?= $menu['location']
                                            ? e($menuLocations[$menu['location']] ?? $menu['location'])
                                            : '<span class="muted">—</span>' ?>
                                    </td>
                                    <td><?= $menu['item_count'] ?> elem</td>
                                    <td>
                                        <div style="display:flex;gap:6px;">
                                            <a href="?action=edit&menu_id=<?= $menu['id'] ?>"
                                               class="btn btn-secondary btn-sm">Szerkesztés</a>
                                            <a href="?action=delete_menu&menu_id=<?= $menu['id'] ?>&csrf_token=<?= Auth::csrfToken() ?>"
                                               class="btn btn-danger btn-sm"
                                               onclick="return confirm('Törli a menüt?')">🗑️</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Új menü -->
    <div class="new-menu-panel">
        <div class="meta-box">
            <div class="meta-box-header"><h4>Új menü létrehozása</h4></div>
            <div class="meta-box-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="form-group">
                        <label>Menü neve</label>
                        <input type="text" name="menu_name"
                               placeholder="Pl.: Főmenü" required>
                    </div>
                    <div class="form-group">
                        <label>Megjelenési helyszín</label>
                        <select name="menu_location">
                            <option value="">— Nincs megadva —</option>
                            <?php foreach ($menuLocations as $val => $label): ?>
                                <option value="<?= $val ?>"><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="create_menu" value="1"
                            class="btn btn-primary btn-full">
                        + Menü létrehozása
                    </button>
                </form>
            </div>
        </div>

        <!-- Helyszínek állapota -->
        <div class="meta-box" style="margin-top:16px;">
            <div class="meta-box-header"><h4>Helyszínek</h4></div>
            <div class="meta-box-body">
                <?php foreach ($menuLocations as $loc => $label):
                    $assigned = db()->queryOne(
                        "SELECT name FROM menus WHERE location=?", [$loc]
                    );
                ?>
                    <div class="location-row">
                        <div class="location-info">
                            <span class="location-label"><?= e($label) ?></span>
                        </div>
                        <div class="location-status">
                            <?php if ($assigned): ?>
                                <span class="badge badge-published">
                                    <?= e($assigned['name']) ?>
                                </span>
                            <?php else: ?>
                                <span class="badge badge-draft">Nincs hozzárendelve</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

</div>

<?php require_once __DIR__ . '/layout/footer.php'; ?>