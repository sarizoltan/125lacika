<?php
$pageTitle = 'Közvetlen hivatkozások';
require_once __DIR__ . '/layout/header.php';

// ── MENTÉS ───────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');

    $structure     = $_POST['permalink_structure'] ?? '/%postname%/';
    $categoryBase  = trim($_POST['category_base'] ?? 'kategoria');
    $tagBase       = trim($_POST['tag_base'] ?? 'cimke');
    $pageBase      = trim($_POST['page_base'] ?? '');
    $postsPerPage  = max(1, min(100, (int)($_POST['posts_per_page'] ?? 10)));
    $dateArchive   = isset($_POST['date_archive']) ? 1 : 0;
    $authorArchive = isset($_POST['author_archive']) ? 1 : 0;

    setSetting('permalink_structure',  $structure);
    setSetting('category_base',        $categoryBase ?: 'kategoria');
    setSetting('tag_base',             $tagBase ?: 'cimke');
    setSetting('page_base',            $pageBase);
    setSetting('posts_per_page',       $postsPerPage);
    setSetting('date_archive',         $dateArchive);
    setSetting('author_archive',       $authorArchive);

    // .htaccess újragenerálás
    generateHtaccess($structure);

    setFlash('success', 'Hivatkozás beállítások mentve és .htaccess frissítve.');
    redirect(ADMIN_URL . '/permalinks.php');
}

// .htaccess generáló
function generateHtaccess($structure) {
    $htaccess = "# CMS – Auto generált\n";
    $htaccess .= "Options -Indexes\n\n";
    $htaccess .= "<IfModule mod_rewrite.c>\n";
    $htaccess .= "    RewriteEngine On\n";
    $htaccess .= "    RewriteBase /weboldal/\n\n";
    $htaccess .= "    # Admin és API védelem\n";
    $htaccess .= "    RewriteRule ^admin/ - [L]\n";
    $htaccess .= "    RewriteRule ^api/   - [L]\n";
    $htaccess .= "    RewriteRule ^core/  - [F,L]\n";
    $htaccess .= "    RewriteRule ^install/ - [F,L]\n\n";
    $htaccess .= "    # Létező fájlok és mappák átengedése\n";
    $htaccess .= "    RewriteCond %{REQUEST_FILENAME} !-f\n";
    $htaccess .= "    RewriteCond %{REQUEST_FILENAME} !-d\n\n";
    $htaccess .= "    # Minden más a routerre\n";
    $htaccess .= "    RewriteRule ^(.*)$ index.php?route=$1 [QSA,L]\n";
    $htaccess .= "</IfModule>\n\n";
    $htaccess .= "# Biztonság\n";
    $htaccess .= "<FilesMatch \"\.(sql|log|env|ini|sh)$\">\n";
    $htaccess .= "    Order allow,deny\n";
    $htaccess .= "    Deny from all\n";
    $htaccess .= "</FilesMatch>\n";

    $path = __DIR__ . '/../../.htaccess';
    file_put_contents($path, $htaccess);
}

// Beállítások betöltése
$currentStructure  = getSetting('permalink_structure', '/%postname%/');
$categoryBase      = getSetting('category_base',       'kategoria');
$tagBase           = getSetting('tag_base',            'cimke');
$pageBase          = getSetting('page_base',           '');
$postsPerPage      = getSetting('posts_per_page',      '10');
$dateArchive       = getSetting('date_archive',        '1');
$authorArchive     = getSetting('author_archive',      '1');

// Előre definiált struktúrák
$structures = [
    'plain'       => [
        'value'   => '/?p=%post_id%',
        'label'   => 'Egyszerű',
        'example' => '/?p=123',
    ],
    'day'         => [
        'value'   => '/%year%/%monthnum%/%day%/%postname%/',
        'label'   => 'Dátum és név',
        'example' => '/2026/08/23/pelda-bejegyzes/',
    ],
    'month'       => [
        'value'   => '/%year%/%monthnum%/%postname%/',
        'label'   => 'Hónap és név',
        'example' => '/2026/08/pelda-bejegyzes/',
    ],
    'numeric'     => [
        'value'   => '/archivum/%post_id%',
        'label'   => 'Numerikus',
        'example' => '/archivum/123',
    ],
    'postname'    => [
        'value'   => '/%postname%/',
        'label'   => 'Bejegyzés neve',
        'example' => '/pelda-bejegyzes/',
    ],
    'category'    => [
        'value'   => '/%category%/%postname%/',
        'label'   => 'Kategória és név',
        'example' => '/hirek/pelda-bejegyzes/',
    ],
    'custom'      => [
        'value'   => $currentStructure,
        'label'   => 'Egyéni',
        'example' => '',
    ],
];

// Meghatározza melyik van kiválasztva
$selectedKey = 'custom';
foreach ($structures as $key => $s) {
    if ($key !== 'custom' && $s['value'] === $currentStructure) {
        $selectedKey = $key;
        break;
    }
}
?>

<div class="page-header">
    <h2>Közvetlen hivatkozások</h2>
    <button form="permalinkForm" type="submit" class="btn btn-primary">💾 Mentés</button>
</div>

<form method="POST" id="permalinkForm">
    <?= csrfField() ?>

    <div class="settings-form" style="max-width:800px;">

        <!-- Struktúra választó -->
        <div class="settings-section">
            <h3>URL struktúra</h3>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
                Az URL struktúra határozza meg, hogyan épülnek fel a bejegyzések hivatkozásai.
                A legjobb SEO eredmény érdekében a <strong>Bejegyzés neve</strong> opció ajánlott.
            </p>

            <div class="permalink-options">
                <?php foreach ($structures as $key => $s):
                    if ($key === 'custom') continue;
                ?>
                    <label class="permalink-option <?= $selectedKey === $key ? 'selected' : '' ?>"
                           data-value="<?= e($s['value']) ?>">
                        <input type="radio" name="permalink_key" value="<?= $key ?>"
                               <?= $selectedKey === $key ? 'checked' : '' ?>>
                        <div class="permalink-option-info">
                            <div class="permalink-option-label"><?= e($s['label']) ?></div>
                            <div class="permalink-option-example"><?= SITE_URL . $s['example'] ?></div>
                        </div>
                    </label>
                <?php endforeach; ?>

                <!-- Egyéni -->
                <label class="permalink-option <?= $selectedKey === 'custom' ? 'selected' : '' ?>"
                       data-value="custom">
                    <input type="radio" name="permalink_key" value="custom"
                           <?= $selectedKey === 'custom' ? 'checked' : '' ?>>
                    <div class="permalink-option-info">
                        <div class="permalink-option-label">Egyéni struktúra</div>
                        <div class="permalink-option-example">
                            Adj meg saját struktúrát az elérhető tagek használatával.
                        </div>
                    </div>
                </label>
            </div>

            <!-- Egyéni mező -->
            <div class="custom-structure-wrap" id="customStructureWrap"
                 style="<?= $selectedKey === 'custom' ? '' : 'display:none' ?>">
                <div class="form-group" style="margin-top:16px;">
                    <label>Egyéni struktúra</label>
                    <input type="text" name="permalink_structure" id="permalinkStructure"
                           value="<?= e($currentStructure) ?>"
                           placeholder="/%postname%/">
                </div>
                <div class="structure-tags">
                    <span class="structure-tag-label">Elérhető tagek:</span>
                    <?php
                    $tags = [
                        '%year%'      => 'Év',
                        '%monthnum%'  => 'Hónap',
                        '%day%'       => 'Nap',
                        '%post_id%'   => 'ID',
                        '%postname%'  => 'Slug',
                        '%category%'  => 'Kategória',
                        '%author%'    => 'Szerző',
                    ];
                    foreach ($tags as $tag => $label):
                    ?>
                        <button type="button" class="structure-tag" data-tag="<?= $tag ?>">
                            <?= $tag ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <input type="hidden" name="permalink_structure" id="permalinkStructureHidden"
                   value="<?= e($currentStructure) ?>">

            <!-- Élő előnézet -->
            <div class="permalink-preview" id="permalinkPreview">
                <span class="preview-label">Előnézet:</span>
                <span class="preview-url" id="previewUrl"><?= SITE_URL . $currentStructure ?></span>
            </div>
        </div>

        <!-- Opcionális alapok -->
        <div class="settings-section">
            <h3>Kategória és Címke alap</h3>
            <p style="font-size:13px;color:var(--text-muted);margin-bottom:16px;">
                Ha üresen hagyod, az alapértelmezett értékek lesznek érvényesek.
            </p>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Kategória alap</label>
                    <div class="input-prefix-wrap">
                        <span class="input-prefix"><?= SITE_URL ?>/</span>
                        <input type="text" name="category_base"
                               value="<?= e($categoryBase) ?>"
                               placeholder="kategoria">
                    </div>
                    <p class="help-text">Pl.: <?= SITE_URL ?>/<?= e($categoryBase) ?>/hirek/</p>
                </div>
                <div class="form-group">
                    <label>Címke alap</label>
                    <div class="input-prefix-wrap">
                        <span class="input-prefix"><?= SITE_URL ?>/</span>
                        <input type="text" name="tag_base"
                               value="<?= e($tagBase) ?>"
                               placeholder="cimke">
                    </div>
                    <p class="help-text">Pl.: <?= SITE_URL ?>/<?= e($tagBase) ?>/php/</p>
                </div>
            </div>
        </div>

        <!-- Oldalszámozás -->
        <div class="settings-section">
            <h3>Megjelenítési beállítások</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
                <div class="form-group">
                    <label>Bejegyzések száma oldalanként</label>
                    <input type="number" name="posts_per_page"
                           value="<?= e($postsPerPage) ?>"
                           min="1" max="100"
                           style="width:100px;">
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:10px;margin-top:12px;">
                <label class="checkbox-label">
                    <input type="checkbox" name="date_archive" value="1"
                           <?= $dateArchive ? 'checked' : '' ?>>
                    Dátum alapú archívum engedélyezése
                    <span class="help-text" style="margin:0;">(pl.: /2026/08/)</span>
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="author_archive" value="1"
                           <?= $authorArchive ? 'checked' : '' ?>>
                    Szerző archívum engedélyezése
                    <span class="help-text" style="margin:0;">(pl.: /szerzo/admin/)</span>
                </label>
            </div>
        </div>

        <!-- .htaccess állapot -->
        <div class="settings-section">
            <h3>.htaccess állapot</h3>
            <?php
            $htaccessPath = __DIR__ . '/../../.htaccess';
            $htaccessExists   = file_exists($htaccessPath);
            $htaccessWritable = $htaccessExists
                ? is_writable($htaccessPath)
                : is_writable(dirname($htaccessPath));
            ?>
            <div class="htaccess-status">
                <div class="htaccess-row">
                    <span>Fájl létezik:</span>
                    <span class="<?= $htaccessExists ? 'status-ok' : 'status-err' ?>">
                        <?= $htaccessExists ? '✅ Igen' : '❌ Nem' ?>
                    </span>
                </div>
                <div class="htaccess-row">
                    <span>Írható:</span>
                    <span class="<?= $htaccessWritable ? 'status-ok' : 'status-err' ?>">
                        <?= $htaccessWritable ? '✅ Igen' : '❌ Nem (állítsd be: chmod 644)' ?>
                    </span>
                </div>
                <?php if ($htaccessExists): ?>
                    <div class="htaccess-row">
                        <span>Utoljára módosítva:</span>
                        <span><?= date('Y.m.d H:i', filemtime($htaccessPath)) ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($htaccessExists): ?>
                <div style="margin-top:12px;">
                    <button type="button" class="btn btn-secondary btn-sm" id="showHtaccess">
                        📄 .htaccess tartalom megtekintése
                    </button>
                    <pre class="htaccess-preview" id="htaccessContent" style="display:none;"><?= e(file_get_contents($htaccessPath)) ?></pre>
                </div>
            <?php endif; ?>
        </div>

        <div style="display:flex;gap:8px;">
            <button type="submit" class="btn btn-primary">💾 Beállítások mentése</button>
        </div>

    </div>
</form>

<script>
const siteUrl    = '<?= SITE_URL ?>';
const structures = <?= json_encode(array_column(
    array_filter($structures, fn($k) => $k !== 'custom', ARRAY_FILTER_USE_KEY),
    'value',
    null
)) ?>;

const structureMap = <?= json_encode(
    array_combine(
        array_keys(array_filter($structures, fn($k) => $k !== 'custom', ARRAY_FILTER_USE_KEY)),
        array_column(array_filter($structures, fn($k) => $k !== 'custom', ARRAY_FILTER_USE_KEY), 'value')
    )
) ?>;

// Radio gombok
document.querySelectorAll('input[name="permalink_key"]').forEach(radio => {
    radio.addEventListener('change', function() {
        // Kijelölés vizuális
        document.querySelectorAll('.permalink-option').forEach(o => o.classList.remove('selected'));
        this.closest('.permalink-option').classList.add('selected');

        const isCustom = this.value === 'custom';
        document.getElementById('customStructureWrap').style.display = isCustom ? 'block' : 'none';

        if (!isCustom) {
            const val = structureMap[this.value] || '/%postname%/';
            document.getElementById('permalinkStructure').value      = val;
            document.getElementById('permalinkStructureHidden').value = val;
            updatePreview(val);
        } else {
            const val = document.getElementById('permalinkStructure').value;
            document.getElementById('permalinkStructureHidden').value = val;
            updatePreview(val);
        }
    });
});

// Egyéni struktúra input
document.getElementById('permalinkStructure')?.addEventListener('input', function() {
    document.getElementById('permalinkStructureHidden').value = this.value;
    updatePreview(this.value);
});

// Tag gombok
document.querySelectorAll('.structure-tag').forEach(btn => {
    btn.addEventListener('click', function() {
        const input = document.getElementById('permalinkStructure');
        const pos   = input.selectionStart;
        const val   = input.value;
        input.value = val.slice(0, pos) + this.dataset.tag + val.slice(pos);
        document.getElementById('permalinkStructureHidden').value = input.value;
        updatePreview(input.value);
        input.focus();
    });
});

// Előnézet frissítés
function updatePreview(structure) {
    const example = structure
        .replace('%year%',     '2026')
        .replace('%monthnum%', '08')
        .replace('%day%',      '23')
        .replace('%post_id%',  '42')
        .replace('%postname%', 'pelda-bejegyzes')
        .replace('%category%', 'hirek')
        .replace('%author%',   'admin');
    document.getElementById('previewUrl').textContent = siteUrl + example;
}

updatePreview('<?= e($currentStructure) ?>');

// .htaccess megjelenítés
document.getElementById('showHtaccess')?.addEventListener('click', function() {
    const pre = document.getElementById('htaccessContent');
    const visible = pre.style.display !== 'none';
    pre.style.display = visible ? 'none' : 'block';
    this.textContent  = visible ? '📄 .htaccess tartalom megtekintése' : '🔼 Bezárás';
});

// Form submit – hidden mező szinkron
document.getElementById('permalinkForm').addEventListener('submit', function() {
    const activeRadio = document.querySelector('input[name="permalink_key"]:checked');
    if (activeRadio && activeRadio.value !== 'custom') {
        document.getElementById('permalinkStructureHidden').value =
            structureMap[activeRadio.value] || '/%postname%/';
    } else {
        document.getElementById('permalinkStructureHidden').value =
            document.getElementById('permalinkStructure').value;
    }
    // A PHP a hidden mezőt veszi figyelembe
    document.getElementById('permalinkStructure').name = '';
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>