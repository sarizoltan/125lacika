<?php
$isEdit    = !empty($post);
$postTitle = $isEdit ? e($post['title']) : 'Új bejegyzés';
$pageTitle = $postTitle;
?>

<div class="page-header">
    <h2><?= $postTitle ?></h2>
    <div class="header-actions">
        <a href="<?= ADMIN_URL ?>/posts.php" class="btn btn-secondary">← Vissza</a>
        <?php if ($isEdit && $post['status'] === 'published'): ?>
            <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/" target="_blank" class="btn btn-secondary">
                🌐 Megtekintés
            </a>
        <?php endif; ?>
    </div>
</div>

<form method="POST" action="<?= ADMIN_URL ?>/posts.php" id="postForm">
    <?= csrfField() ?>
    <input type="hidden" name="post_id"   value="<?= $isEdit ? $post['id'] : 0 ?>">
    <input type="hidden" name="save_post" value="1">
    <input type="hidden" name="status"    id="statusHidden"
           value="<?= $isEdit ? e($post['status']) : 'draft' ?>">

    <div class="editor-layout">

        <!-- BAL OLDAL -->
        <div class="editor-main">

            <div class="editor-title-wrap">
                <input type="text" name="title" id="postTitle" class="editor-title"
                       placeholder="Cím megadása"
                       value="<?= $isEdit ? e($post['title']) : '' ?>" required>
                <div class="slug-row">
                    <span>Hivatkozás:</span>
                    <span class="slug-base"><?= SITE_URL ?>/</span>
                    <input type="text" name="slug" id="postSlug"
                           value="<?= $isEdit ? e($post['slug']) : '' ?>" class="slug-input">
                    <span>/</span>
                </div>
            </div>

            <div class="editor-wrap">
                <div id="editor"></div>
                <textarea name="content" id="postContent"
                          style="display:none;"><?= $isEdit ? e($post['content']) : '' ?></textarea>
            </div>

            <div class="meta-box">
                <div class="meta-box-header"><h4>Kivonat</h4></div>
                <div class="meta-box-body">
                    <textarea name="excerpt" rows="3"
                              placeholder="Rövid leírás (elhagyható)"><?= $isEdit ? e($post['excerpt']) : '' ?></textarea>
                </div>
            </div>

            <div class="meta-box">
                <div class="meta-box-header"><h4>SEO beállítások</h4></div>
                <div class="meta-box-body">
                    <div class="form-group">
                        <label>Meta cím</label>
                        <input type="text" name="meta_title"
                               value="<?= $isEdit ? e($post['meta_title']) : '' ?>"
                               placeholder="Üresen hagyva a bejegyzés címe lesz">
                        <div class="char-count"><span id="metaTitleCount">0</span>/60</div>
                    </div>
                    <div class="form-group">
                        <label>Meta leírás</label>
                        <textarea name="meta_desc" rows="2"
                                  placeholder="Max. 160 karakter"><?= $isEdit ? e($post['meta_desc']) : '' ?></textarea>
                        <div class="char-count"><span id="metaDescCount">0</span>/160</div>
                    </div>
                </div>
            </div>

        </div>

        <!-- JOBB OLDAL -->
        <div class="editor-sidebar">

            <div class="meta-box">
                <div class="meta-box-header"><h4>Közzététel</h4></div>
                <div class="meta-box-body">
                    <div class="form-group">
                        <label>Státusz</label>
                        <!-- select-nek NINCS name attribútuma – a hidden mező küldi az értéket -->
                        <select id="postStatus">
                            <option value="draft"     <?= ($isEdit && $post['status']==='draft')     ? 'selected':'' ?>>Vázlat</option>
                            <option value="published" <?= ($isEdit && $post['status']==='published') ? 'selected':'' ?>>Közzétett</option>
                            <option value="scheduled" <?= ($isEdit && $post['status']==='scheduled') ? 'selected':'' ?>>Ütemezett</option>
                        </select>
                    </div>
                    <div class="form-group" id="publishDateWrap"
                         style="<?= ($isEdit && $post['status']==='scheduled') ? '' : 'display:none' ?>">
                        <label>Közzététel időpontja</label>
                        <input type="datetime-local" name="published_at"
                               value="<?= $isEdit && $post['published_at']
                                   ? date('Y-m-d\TH:i', strtotime($post['published_at'])) : '' ?>">
                    </div>
                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="comment_status" value="1"
                                   <?= (!$isEdit || $post['comment_status']) ? 'checked':'' ?>>
                            Hozzászólások engedélyezve
                        </label>
                    </div>
                    <div class="publish-actions">
                        <!-- gombnak NINCS name="status" – ne ütközzön a hidden mezővel! -->
                        <button type="submit" class="btn btn-primary btn-full">
                            <?= $isEdit ? '💾 Mentés' : '✅ Létrehozás' ?>
                        </button>
                        <?php if (!$isEdit): ?>
                            <button type="button" class="btn btn-secondary btn-full"
                                    style="margin-top:6px;" onclick="saveAsDraft()">
                                Mentés vázlatként
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="meta-box">
                <div class="meta-box-header"><h4>Kiemelt kép</h4></div>
                <div class="meta-box-body">
                    <input type="hidden" name="featured_image" id="featuredImageId"
                           value="<?= $isEdit ? ($post['featured_image'] ?? 0) : 0 ?>">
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

            <div class="meta-box">
                <div class="meta-box-header">
                    <h4>Kategóriák</h4>
                    <button type="button" class="meta-box-toggle" id="newCatToggle">+ Új</button>
                </div>
                <div class="meta-box-body">
                    <div class="category-list" id="categoryList">
                        <?php foreach ($allCategories as $cat): ?>
                            <label class="checkbox-label">
                                <input type="checkbox" name="categories[]"
                                       value="<?= $cat['id'] ?>"
                                       <?= in_array($cat['id'], $postCategories) ? 'checked':'' ?>>
                                <?= e($cat['name']) ?>
                            </label>
                        <?php endforeach; ?>
                        <?php if (empty($allCategories)): ?>
                            <p class="muted">Még nincs kategória.</p>
                        <?php endif; ?>
                    </div>
                    <div id="newCatForm" style="display:none; margin-top:12px;">
                        <input type="text" id="newCatName" placeholder="Kategória neve"
                               style="width:100%;margin-bottom:6px;">
                        <button type="button" class="btn btn-secondary btn-full" id="addCatBtn">
                            Hozzáadás
                        </button>
                        <div id="catError" style="color:red;font-size:12px;margin-top:4px;"></div>
                    </div>
                </div>
            </div>

            <div class="meta-box">
                <div class="meta-box-header"><h4>Címkék</h4></div>
                <div class="meta-box-body">
                    <input type="text" name="tags" id="tagsInput"
                           value="<?= e($postTagsStr) ?>"
                           placeholder="Vesszővel elválasztva...">
                    <p class="help-text">Pl.: php, mysql, webfejlesztés</p>
                </div>
            </div>

        </div>
    </div>
</form>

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
// ── API URL-ek – SITE_URL/api/ ────────────────────────────
const MEDIA_API = '<?= SITE_URL ?>/api/media.php';
const POSTS_API = '<?= SITE_URL ?>/api/posts.php';
const UPLOAD_URL = '<?= UPLOAD_URL ?>';

// ── Quill ─────────────────────────────────────────────────
const quill = new Quill('#editor', {
    theme: 'snow',
    placeholder: 'Írd ide a bejegyzés tartalmát...',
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

const savedContent = document.getElementById('postContent').value;
if (savedContent) quill.clipboard.dangerouslyPasteHTML(savedContent);

// ── Státusz select → hidden mező szinkron ─────────────────
const statusSelect = document.getElementById('postStatus');
const statusHidden = document.getElementById('statusHidden');
statusSelect.addEventListener('change', function() {
    statusHidden.value = this.value;
    document.getElementById('publishDateWrap').style.display =
        this.value === 'scheduled' ? 'block' : 'none';
});

// ── Form submit ───────────────────────────────────────────
document.getElementById('postForm').addEventListener('submit', function() {
    document.getElementById('postContent').value = quill.root.innerHTML;
    statusHidden.value = statusSelect.value;
});

function saveAsDraft() {
    statusHidden.value = 'draft';
    document.getElementById('postContent').value = quill.root.innerHTML;
    document.getElementById('postForm').submit();
}

// ── Slug ─────────────────────────────────────────────────
const titleInput = document.getElementById('postTitle');
const slugInput  = document.getElementById('postSlug');
let slugEdited   = <?= ($isEdit && $post) ? 'true' : 'false' ?>;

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
        .trim();
}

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

// ── Kategória toggle ──────────────────────────────────────
document.getElementById('newCatToggle').addEventListener('click', function() {
    const form = document.getElementById('newCatForm');
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
});

// ── Új kategória AJAX ─────────────────────────────────────
document.getElementById('addCatBtn').addEventListener('click', function() {
    const name   = document.getElementById('newCatName').value.trim();
    const errDiv = document.getElementById('catError');
    errDiv.textContent = '';
    if (!name) { errDiv.textContent = 'Add meg a kategória nevét!'; return; }

    this.disabled = true;
    fetch(POSTS_API, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ action: 'add_category', name })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            const list  = document.getElementById('categoryList');
            const label = document.createElement('label');
            label.className = 'checkbox-label';
            label.innerHTML = `<input type="checkbox" name="categories[]"
                                      value="${data.id}" checked> ${data.name}`;
            list.appendChild(label);
            document.getElementById('newCatName').value = '';
            document.getElementById('newCatForm').style.display = 'none';
        } else {
            errDiv.textContent = 'Hiba!';
        }
    })
    .catch(() => errDiv.textContent = 'Kapcsolati hiba!')
    .finally(() => { this.disabled = false; });
});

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
    const grid = document.getElementById('mediaGrid');
    grid.innerHTML = '<p style="padding:20px;color:#666;">Betöltés...</p>';

    fetch(`${MEDIA_API}?action=list&type=image`)
    .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(data => {
        grid.innerHTML = '';
        const items = data.items || [];
        if (!items.length) {
            grid.innerHTML = '<p style="padding:20px;color:#666;">Nincs feltöltött kép.</p>';
            return;
        }
        items.forEach(item => {
            const div = document.createElement('div');
            div.className = 'media-grid-item';
            div.innerHTML = `<img src="${UPLOAD_URL}${item.path}" alt="${item.alt||''}">`;
            div.addEventListener('click', () => {
                document.getElementById('featuredImageId').value = item.id;
                document.getElementById('featuredImagePreview').innerHTML =
                    `<img src="${UPLOAD_URL}${item.path}" alt=""
                          style="width:100%;border-radius:4px;margin-bottom:8px;">`;
                document.getElementById('selectFeaturedImage').textContent = '🔄 Kép cseréje';
                document.getElementById('mediaModal').style.display = 'none';
            });
            grid.appendChild(div);
        });
    })
    .catch(err => {
        grid.innerHTML = `<p style="padding:20px;color:red;">Hiba: ${err.message}</p>`;
    });
}
</script>
