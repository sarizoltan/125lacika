<?php
$isEdit    = !empty($page);
$pageTitle = $isEdit ? e($page['title']) : 'Új oldal';

// Szülő oldal fa felépítés
function buildPageTree($pages, $parentId = null, $depth = 0) {
    $tree = [];
    foreach ($pages as $p) {
        if ($p['parent_id'] == $parentId) {
            $p['depth'] = $depth;
            $tree[] = $p;
            $children = buildPageTree($pages, $p['id'], $depth + 1);
            $tree = array_merge($tree, $children);
        }
    }
    return $tree;
}
$pageTree = buildPageTree($allPages);
?>

<div class="page-header">
    <h2><?= $pageTitle ?></h2>
    <div class="header-actions">
        <a href="<?= ADMIN_URL ?>/pages.php" class="btn btn-secondary">← Vissza</a>
        <?php if ($isEdit && $page['status'] === 'published'): ?>
            <a href="<?= SITE_URL ?>/<?= e($page['slug']) ?>" target="_blank" class="btn btn-secondary">
                🌐 Megtekintés
            </a>
        <?php endif; ?>
    </div>
</div>

<form method="POST" action="<?= ADMIN_URL ?>/pages.php" id="pageForm">
    <?= csrfField() ?>
    <input type="hidden" name="page_id" value="<?= $isEdit ? $page['id'] : 0 ?>">

    <div class="editor-layout">

        <!-- BAL OLDAL -->
        <div class="editor-main">

            <!-- Cím -->
            <div class="editor-title-wrap">
                <input
                    type="text"
                    name="title"
                    id="pageTitle"
                    class="editor-title"
                    placeholder="Oldal címe"
                    value="<?= $isEdit ? e($page['title']) : '' ?>"
                    required
                >
                <div class="slug-row">
                    <span>Hivatkozás:</span>
                    <span class="slug-base"><?= SITE_URL ?>/</span>
                    <input type="text" name="slug" id="pageSlug"
                           value="<?= $isEdit ? e($page['slug']) : '' ?>"
                           class="slug-input">
                    <span>/</span>
                </div>
            </div>

            <!-- Szerkesztő -->
            <div class="editor-wrap">
                <div id="editor"></div>
                <textarea name="content" id="pageContent" style="display:none;"><?= $isEdit ? e($page['content']) : '' ?></textarea>
            </div>

            <!-- Kivonat -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>Kivonat</h4></div>
                <div class="meta-box-body">
                    <textarea name="excerpt" rows="3"
                              placeholder="Rövid leírás (opcionális)"><?= $isEdit ? e($page['excerpt']) : '' ?></textarea>
                </div>
            </div>

            <!-- SEO -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>SEO beállítások</h4></div>
                <div class="meta-box-body">
                    <div class="form-group">
                        <label>Meta cím</label>
                        <input type="text" name="meta_title"
                               value="<?= $isEdit ? e($page['meta_title']) : '' ?>"
                               placeholder="Üresen hagyva az oldal címe lesz">
                        <div class="char-count"><span id="metaTitleCount">0</span>/60</div>
                    </div>
                    <div class="form-group">
                        <label>Meta leírás</label>
                        <textarea name="meta_desc" rows="2"
                                  placeholder="Max. 160 karakter"><?= $isEdit ? e($page['meta_desc']) : '' ?></textarea>
                        <div class="char-count"><span id="metaDescCount">0</span>/160</div>
                    </div>
                </div>
            </div>

        </div>

        <!-- JOBB OLDAL -->
        <div class="editor-sidebar">

            <!-- Közzététel -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>Közzététel</h4></div>
                <div class="meta-box-body">
                    <div class="form-group">
                        <label>Státusz</label>
                        <select name="status" id="pageStatus">
                            <option value="draft"     <?= ($isEdit && $page['status']==='draft')     ? 'selected':'' ?>>Vázlat</option>
                            <option value="published" <?= ($isEdit && $page['status']==='published') ? 'selected':'' ?>>Közzétett</option>
                            <option value="scheduled" <?= ($isEdit && $page['status']==='scheduled') ? 'selected':'' ?>>Ütemezett</option>
                        </select>
                    </div>
                    <div class="form-group" id="publishDateWrap"
                         style="<?= ($isEdit && $page['status']==='scheduled') ? '' : 'display:none' ?>">
                        <label>Közzététel időpontja</label>
                        <input type="datetime-local" name="published_at"
                               value="<?= $isEdit && $page['published_at'] ? date('Y-m-d\TH:i', strtotime($page['published_at'])) : '' ?>">
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="comment_status" value="1"
                                   <?= (!$isEdit || $page['comment_status']) ? 'checked' : '' ?>>
                            Hozzászólások engedélyezve
                        </label>
                    </div>
                    <div class="publish-actions">
                        <button type="submit" class="btn btn-primary btn-full">
                            <?= $isEdit ? '💾 Mentés' : '✅ Létrehozás' ?>
                        </button>
                        <?php if (!$isEdit): ?>
                            <button type="submit" name="status" value="draft"
                                    class="btn btn-secondary btn-full" style="margin-top:6px;">
                                Mentés vázlatként
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Oldal attribútumok -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>Oldal attribútumok</h4></div>
                <div class="meta-box-body">

                    <!-- Szülő oldal -->
                    <div class="form-group">
                        <label>Szülő oldal</label>
                        <select name="parent_id">
                            <option value="0">— Nincs szülő oldal —</option>
                            <?php foreach ($pageTree as $p): ?>
                                <option value="<?= $p['id'] ?>"
                                    <?= ($isEdit && $page['parent_id'] == $p['id']) ? 'selected' : '' ?>>
                                    <?= str_repeat('&nbsp;&nbsp;&nbsp;', $p['depth']) ?>
                                    <?= e($p['title']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sablon -->
                    <div class="form-group">
                        <label>Sablon</label>
                        <select name="template">
                            <?php foreach ($templates as $value => $label): ?>
                                <option value="<?= e($value) ?>"
                                    <?= ($isEdit && $page['template'] === $value) ? 'selected' : '' ?>>
                                    <?= e($label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Sorrend -->
                    <div class="form-group">
                        <label>Sorrend</label>
                        <input type="number" name="menu_order" min="0"
                               value="0"
                               style="width:80px;">
                        <p class="help-text">Kisebb szám = előrébb kerül a listában</p>
                    </div>

                </div>
            </div>

            <!-- Kiemelt kép -->
            <div class="meta-box">
                <div class="meta-box-header"><h4>Kiemelt kép</h4></div>
                <div class="meta-box-body">
                    <input type="hidden" name="featured_image" id="featuredImageId"
                           value="<?= $isEdit ? ($page['featured_image'] ?? 0) : 0 ?>">
                    <div id="featuredImagePreview">
                        <?php if ($featuredMedia): ?>
                            <img src="<?= UPLOAD_URL . e($featuredMedia['path']) ?>"
                                 alt="" style="width:100%;border-radius:4px;margin-bottom:8px;">
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-secondary btn-full" id="selectFeaturedImage">
                        <?= $featuredMedia ? '🔄 Kép cseréje' : '🖼️ Kép kiválasztása' ?>
                    </button>
                    <?php if ($featuredMedia): ?>
                        <button type="button" class="btn btn-secondary btn-full"
                                id="removeFeaturedImage" style="margin-top:6px;">
                            ✕ Kép eltávolítása
                        </button>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</form>

<!-- Médiatár modal -->
<div class="modal" id="mediaModal" style="display:none;">
    <div class="modal-overlay" id="mediaModalOverlay"></div>
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <h3>Médiatár</h3>
            <button class="modal-close" id="mediaModalClose">✕</button>
        </div>
        <div class="modal-body">
            <div class="media-grid" id="mediaGrid"></div>
        </div>
    </div>
</div>

<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<link rel="stylesheet" href="https://cdn.quilljs.com/1.3.7/quill.snow.css">

<script>
// ── Quill ─────────────────────────────────────────────────
const quill = new Quill('#editor', {
    theme: 'snow',
    placeholder: 'Írd ide az oldal tartalmát...',
    modules: {
        toolbar: [
            [{ header: [1,2,3,4,false] }],
            ['bold','italic','underline','strike'],
            [{ color:[] },{ background:[] }],
            [{ list:'ordered' },{ list:'bullet' }],
            [{ align:[] }],
            ['blockquote','code-block'],
            ['link','image'],
            ['clean']
        ]
    }
});

const savedContent = document.getElementById('pageContent').value;
if (savedContent) quill.clipboard.dangerouslyPasteHTML(savedContent);

document.getElementById('pageForm').addEventListener('submit', function() {
    document.getElementById('pageContent').value = quill.root.innerHTML;
});

// ── Slug ─────────────────────────────────────────────────
const titleInput = document.getElementById('pageTitle');
const slugInput  = document.getElementById('pageSlug');
let slugEdited   = <?= ($isEdit && $page) ? 'true' : 'false' ?>;

titleInput.addEventListener('input', function() {
    if (!slugEdited) slugInput.value = slugify(this.value);
});
slugInput.addEventListener('input',  () => slugEdited = true);
slugInput.addEventListener('blur',   function() { this.value = slugify(this.value); });

function slugify(text) {
    const map = {'á':'a','é':'e','í':'i','ó':'o','ö':'o','ő':'o','ú':'u','ü':'u','ű':'u'};
    return text.toLowerCase()
        .replace(/[áéíóöőúüű]/g, m => map[m] || m)
        .replace(/[^a-z0-9\s-]/g, '')
        .replace(/[\s]+/g, '-')
        .replace(/-+/g, '-')
        .trim('-');
}

// ── Státusz ───────────────────────────────────────────────
document.getElementById('pageStatus').addEventListener('change', function() {
    document.getElementById('publishDateWrap').style.display =
        this.value === 'scheduled' ? 'block' : 'none';
});

// ── Karakter számláló ─────────────────────────────────────
function charCount(name, countId) {
    const el    = document.querySelector(`[name="${name}"]`);
    const count = document.getElementById(countId);
    if (!el || !count) return;
    count.textContent = el.value.length;
    el.addEventListener('input', () => count.textContent = el.value.length);
}
charCount('meta_title', 'metaTitleCount');
charCount('meta_desc',  'metaDescCount');

// ── Kiemelt kép ───────────────────────────────────────────
document.getElementById('selectFeaturedImage')?.addEventListener('click', openMediaModal);
document.getElementById('removeFeaturedImage')?.addEventListener('click', function() {
    document.getElementById('featuredImageId').value = 0;
    document.getElementById('featuredImagePreview').innerHTML = '';
    this.style.display = 'none';
    document.getElementById('selectFeaturedImage').textContent = '🖼️ Kép kiválasztása';
});

function openMediaModal() {
    document.getElementById('mediaModal').style.display = 'flex';
    loadMediaGrid();
}
document.getElementById('mediaModalClose')?.addEventListener('click', () => {
    document.getElementById('mediaModal').style.display = 'none';
});
document.getElementById('mediaModalOverlay')?.addEventListener('click', () => {
    document.getElementById('mediaModal').style.display = 'none';
});

function loadMediaGrid() {
    fetch('<?= ADMIN_URL ?>/api/media.php?action=list&type=image')
    .then(r => r.json())
    .then(data => {
        const grid = document.getElementById('mediaGrid');
        grid.innerHTML = '';
        data.items.forEach(item => {
            const div = document.createElement('div');
            div.className = 'media-grid-item';
            div.innerHTML = `<img src="<?= UPLOAD_URL ?>${item.path}" alt="${item.alt||''}">`;
            div.addEventListener('click', () => {
                document.getElementById('featuredImageId').value = item.id;
                document.getElementById('featuredImagePreview').innerHTML =
                    `<img src="<?= UPLOAD_URL ?>${item.path}" alt=""
                          style="width:100%;border-radius:4px;margin-bottom:8px;">`;
                document.getElementById('selectFeaturedImage').textContent = '🔄 Kép cseréje';
                document.getElementById('mediaModal').style.display = 'none';
            });
            grid.appendChild(div);
        });
    });
}
</script>