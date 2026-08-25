<?php
$pageTitle = 'Médiatár';
require_once __DIR__ . '/layout/header.php';
require_once __DIR__ . '/../core/uploader.php';
?>

<div class="page-header">
    <h2>Médiatár</h2>
    <button class="btn btn-primary" id="uploadBtn">+ Feltöltés</button>
</div>

<!-- Szűrő és kereső -->
<div class="media-toolbar">
    <div class="media-type-tabs">
        <button class="tab-btn active" data-type="any">Összes</button>
        <button class="tab-btn" data-type="image">Képek</button>
        <button class="tab-btn" data-type="doc">Dokumentumok</button>
    </div>
    <div class="media-search">
        <input type="text" id="mediaSearch" placeholder="Keresés...">
    </div>
    <div class="media-view-toggle">
        <button class="view-btn active" data-view="grid" title="Rács nézet">▦</button>
        <button class="view-btn" data-view="list" title="Lista nézet">☰</button>
    </div>
</div>

<!-- Drag & Drop feltöltési zóna -->
<div class="upload-zone" id="uploadZone">
    <div class="upload-zone-inner">
        <div class="upload-icon">📁</div>
        <div class="upload-text">Húzd ide a fájlokat vagy <label for="fileInput" class="upload-link">böngéssz</label></div>
        <div class="upload-hint">JPG, PNG, GIF, WEBP, PDF, DOC – max. 10MB</div>
        <input type="file" id="fileInput" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx" style="display:none;">
    </div>
    <div class="upload-progress" id="uploadProgress" style="display:none;">
        <div class="progress-bar"><div class="progress-fill" id="progressFill"></div></div>
        <div class="progress-text" id="progressText">Feltöltés...</div>
    </div>
</div>

<!-- Média grid -->
<div class="media-container">
    <div class="media-grid-main" id="mediaGridMain"></div>
    <div class="media-list-main" id="mediaListMain" style="display:none;">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Előnézet</th>
                    <th>Fájlnév</th>
                    <th>Típus</th>
                    <th>Méret</th>
                    <th>Méretek</th>
                    <th>Feltöltve</th>
                    <th>Műveletek</th>
                </tr>
            </thead>
            <tbody id="mediaListBody"></tbody>
        </table>
    </div>
    <div class="media-load-more" id="mediaLoadMore" style="display:none;">
        <button class="btn btn-secondary" id="loadMoreBtn">Továbbiak betöltése</button>
    </div>
</div>

<!-- Médiaelem szerkesztő panel -->
<div class="media-detail-panel" id="mediaDetailPanel" style="display:none;">
    <div class="panel-overlay" id="panelOverlay"></div>
    <div class="panel-box">
        <div class="panel-header">
            <h3>Fájl részletei</h3>
            <button class="modal-close" id="panelClose">✕</button>
        </div>
        <div class="panel-body">
            <div class="panel-preview" id="panelPreview"></div>
            <div class="panel-info">
                <div class="info-row"><span>Fájlnév:</span><strong id="panelFilename"></strong></div>
                <div class="info-row"><span>Típus:</span><strong id="panelMime"></strong></div>
                <div class="info-row"><span>Méret:</span><strong id="panelSize"></strong></div>
                <div class="info-row"><span>Méretek:</span><strong id="panelDimensions"></strong></div>
                <div class="info-row"><span>Feltöltve:</span><strong id="panelDate"></strong></div>
                <div class="info-row"><span>URL:</span>
                    <input type="text" id="panelUrl" readonly onclick="this.select()">
                </div>
            </div>
            <div class="panel-edit">
                <input type="hidden" id="panelId">
                <div class="form-group">
                    <label>Alt szöveg</label>
                    <input type="text" id="panelAlt" placeholder="Leíró szöveg a képhez">
                </div>
                <div class="form-group">
                    <label>Cím</label>
                    <input type="text" id="panelTitle" placeholder="Fájl címe">
                </div>
                <div class="panel-actions">
                    <button class="btn btn-primary" id="panelSave">💾 Mentés</button>
                    <button class="btn btn-danger"  id="panelDelete">🗑️ Törlés</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// ── FONTOS: SITE_URL/api/ – NEM admin/api/ ────────────────
const UPLOAD_URL = '<?= UPLOAD_URL ?>';
const API_URL    = '<?= SITE_URL ?>/api/media.php';

let currentType   = 'any';
let currentSearch = '';
let currentPage   = 1;
let currentView   = 'grid';
let totalItems    = 0;
const perPage     = 40;

// ── Betöltés ─────────────────────────────────────────────
function loadMedia(reset = true) {
    if (reset) {
        currentPage = 1;
        document.getElementById('mediaGridMain').innerHTML = '<div class="media-loading">Betöltés...</div>';
        document.getElementById('mediaListBody').innerHTML = '';
    }

    const params = new URLSearchParams({
        action: 'list',
        type:   currentType,
        s:      currentSearch,
        page:   currentPage,
        limit:  perPage
    });

    fetch(`${API_URL}?${params}`)
    .then(r => {
        if (!r.ok) throw new Error('HTTP ' + r.status);
        return r.json();
    })
    .then(data => {
        totalItems = data.total || 0;
        if (currentView === 'grid') renderGrid(data.items || [], !reset);
        else                        renderList(data.items || [], !reset);

        const loadMore = document.getElementById('mediaLoadMore');
        loadMore.style.display = (currentPage * perPage < totalItems) ? 'flex' : 'none';
    })
    .catch(err => {
        document.getElementById('mediaGridMain').innerHTML =
            `<div class="media-empty" style="color:red;">Hiba: ${err.message}<br>
             Ellenőrizd hogy létezik-e: <code>${API_URL}</code></div>`;
    });
}

function renderGrid(items, append = false) {
    const grid = document.getElementById('mediaGridMain');
    if (!append) grid.innerHTML = '';

    if (!items.length && !append) {
        grid.innerHTML = '<div class="media-empty">Nincs feltöltött fájl.</div>';
        return;
    }

    items.forEach(item => {
        const div      = document.createElement('div');
        div.className  = 'media-item';
        div.dataset.id = item.id;
        const isImage  = item.mime_type.startsWith('image/');
        div.innerHTML  = (isImage
            ? `<div class="media-thumb"><img src="${UPLOAD_URL}${item.path}" alt="${item.alt||''}"></div>`
            : `<div class="media-thumb media-thumb-doc"><span class="doc-icon">${mimeIcon(item.mime_type)}</span></div>`)
            + `<div class="media-name">${item.original_name}</div>`;
        div.addEventListener('click', () => openPanel(item));
        grid.appendChild(div);
    });
}

function renderList(items, append = false) {
    const body = document.getElementById('mediaListBody');
    if (!append) body.innerHTML = '';

    if (!items.length && !append) {
        body.innerHTML = '<tr><td colspan="7" class="empty">Nincs feltöltött fájl.</td></tr>';
        return;
    }

    items.forEach(item => {
        const isImage = item.mime_type.startsWith('image/');
        const tr      = document.createElement('tr');
        tr.innerHTML  = `
            <td style="width:60px;">
                ${isImage
                    ? `<img src="${UPLOAD_URL}${item.path}"
                            style="width:50px;height:50px;object-fit:cover;border-radius:4px;">`
                    : `<span style="font-size:28px;">${mimeIcon(item.mime_type)}</span>`}
            </td>
            <td><a href="#" class="row-title">${item.original_name}</a></td>
            <td>${item.mime_type}</td>
            <td>${formatBytes(item.size)}</td>
            <td>${item.width ? item.width + '×' + item.height : '—'}</td>
            <td>${(item.created_at||'').substring(0,10)}</td>
            <td>
                <button class="btn btn-secondary btn-sm"
                        onclick='openPanel(${JSON.stringify(item)})'>Szerkesztés</button>
            </td>`;
        body.appendChild(tr);
    });
}

function mimeIcon(mime) {
    if (mime.includes('pdf'))                           return '📄';
    if (mime.includes('word'))                          return '📝';
    if (mime.includes('excel') || mime.includes('sheet')) return '📊';
    return '📎';
}

function formatBytes(bytes) {
    if (bytes >= 1048576) return (bytes/1048576).toFixed(1) + ' MB';
    if (bytes >= 1024)    return (bytes/1024).toFixed(0) + ' KB';
    return bytes + ' B';
}

// ── Panel ─────────────────────────────────────────────────
function openPanel(item) {
    const isImage = item.mime_type.startsWith('image/');
    document.getElementById('panelPreview').innerHTML = isImage
        ? `<img src="${UPLOAD_URL}${item.path}" alt="">`
        : `<div class="doc-preview">${mimeIcon(item.mime_type)}<br><small>${item.mime_type}</small></div>`;

    document.getElementById('panelId').value               = item.id;
    document.getElementById('panelFilename').textContent   = item.original_name;
    document.getElementById('panelMime').textContent       = item.mime_type;
    document.getElementById('panelSize').textContent       = formatBytes(item.size);
    document.getElementById('panelDimensions').textContent = item.width
        ? item.width + ' × ' + item.height + ' px' : '—';
    document.getElementById('panelDate').textContent       = (item.created_at||'').substring(0,10);
    document.getElementById('panelUrl').value              = UPLOAD_URL + item.path;
    document.getElementById('panelAlt').value              = item.alt   || '';
    document.getElementById('panelTitle').value            = item.title || '';
    document.getElementById('mediaDetailPanel').style.display = 'flex';
}

document.getElementById('panelClose').addEventListener('click', closePanel);
document.getElementById('panelOverlay').addEventListener('click', closePanel);
function closePanel() {
    document.getElementById('mediaDetailPanel').style.display = 'none';
}

document.getElementById('panelSave').addEventListener('click', function() {
    const id    = document.getElementById('panelId').value;
    const alt   = document.getElementById('panelAlt').value;
    const title = document.getElementById('panelTitle').value;
    fetch(`${API_URL}?action=update`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ id, alt, title })
    })
    .then(r => r.json())
    .then(data => { if (data.success) { closePanel(); showToast('Mentve!'); } });
});

document.getElementById('panelDelete').addEventListener('click', function() {
    if (!confirm('Biztosan törlöd? Ez visszafordíthatatlan!')) return;
    const id = document.getElementById('panelId').value;
    fetch(`${API_URL}?action=delete`, {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ id })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) { closePanel(); loadMedia(); showToast('Fájl törölve.'); }
    });
});

// ── Feltöltés ─────────────────────────────────────────────
function uploadFiles(files) {
    const progress = document.getElementById('uploadProgress');
    const fill     = document.getElementById('progressFill');
    const text     = document.getElementById('progressText');
    const zone     = document.getElementById('uploadZone');

    progress.style.display = 'block';
    zone.classList.add('uploading');

    let done = 0;
    const total = files.length;

    Array.from(files).forEach(file => {
        const fd = new FormData();
        fd.append('file', file);

        fetch(`${API_URL}?action=upload`, { method: 'POST', body: fd })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            done++;
            fill.style.width  = Math.round(done / total * 100) + '%';
            text.textContent  = `${done}/${total} feltöltve`;
            if (!data.success) showToast(data.message || 'Hiba!', 'error');

            if (done === total) {
                setTimeout(() => {
                    progress.style.display = 'none';
                    fill.style.width = '0';
                    zone.classList.remove('uploading');
                    loadMedia();
                    showToast(`${total} fájl feltöltve!`);
                }, 600);
            }
        })
        .catch(err => {
            done++;
            showToast('Feltöltési hiba: ' + err.message, 'error');
            if (done === total) {
                progress.style.display = 'none';
                zone.classList.remove('uploading');
                loadMedia();
            }
        });
    });
}

document.getElementById('uploadBtn').addEventListener('click', () => {
    document.getElementById('fileInput').click();
});
document.getElementById('fileInput').addEventListener('change', function() {
    if (this.files.length) uploadFiles(this.files);
    this.value = '';
});

const uploadZone = document.getElementById('uploadZone');
uploadZone.addEventListener('dragover',  e => { e.preventDefault(); uploadZone.classList.add('drag-over'); });
uploadZone.addEventListener('dragleave', ()  => uploadZone.classList.remove('drag-over'));
uploadZone.addEventListener('drop', e => {
    e.preventDefault();
    uploadZone.classList.remove('drag-over');
    if (e.dataTransfer.files.length) uploadFiles(e.dataTransfer.files);
});

// ── Kereső ────────────────────────────────────────────────
let searchTimer;
document.getElementById('mediaSearch').addEventListener('input', function() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => { currentSearch = this.value.trim(); loadMedia(); }, 400);
});

// ── Típus szűrő ───────────────────────────────────────────
document.querySelectorAll('.tab-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentType = this.dataset.type;
        loadMedia();
    });
});

// ── Nézet váltó ──────────────────────────────────────────
document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        currentView = this.dataset.view;
        document.getElementById('mediaGridMain').style.display = currentView === 'grid' ? '' : 'none';
        document.getElementById('mediaListMain').style.display = currentView === 'list' ? 'block' : 'none';
        loadMedia();
    });
});

// ── Több betöltése ────────────────────────────────────────
document.getElementById('loadMoreBtn').addEventListener('click', function() {
    currentPage++;
    loadMedia(false);
});

// ── Toast ─────────────────────────────────────────────────
function showToast(msg, type = 'success') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = msg;
    document.body.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 10);
    setTimeout(() => { toast.classList.remove('show'); setTimeout(() => toast.remove(), 300); }, 3000);
}

// ── Init ──────────────────────────────────────────────────
loadMedia();
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>
