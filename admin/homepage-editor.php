<?php
$pageTitle = 'Főoldal szerkesztő';
require_once __DIR__ . '/layout/header.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::verifyCsrf($_POST['csrf_token'] ?? '');

    $fields = [
        'hp_topbar_enabled', 'hp_topbar_email', 'hp_topbar_phone',
        'hp_topbar_social_text',
        'hp_hero_title', 'hp_hero_subtitle', 'hp_hero_btn_text',
        'hp_hero_btn_url', 'hp_hero_btn2_text', 'hp_hero_btn2_url',
        'hp_hero_bg_color', 'hp_hero_text_color', 'hp_hero_image',
        'hp_services_enabled', 'hp_services_title', 'hp_services_subtitle',
        'hp_services_items',
        'hp_process_enabled', 'hp_process_title', 'hp_process_subtitle',
        'hp_process_items',
        'hp_compare_enabled', 'hp_compare_title', 'hp_compare_subtitle',
        'hp_compare_col1_title', 'hp_compare_col2_title', 'hp_compare_rows',
        'hp_faq_enabled', 'hp_faq_title', 'hp_faq_subtitle', 'hp_faq_items',
        'hp_testimonials_enabled', 'hp_testimonials_title',
        'hp_testimonials_subtitle', 'hp_testimonials_items',
        'hp_cta_enabled', 'hp_cta_title', 'hp_cta_subtitle',
        'hp_cta_btn_text', 'hp_cta_btn_url', 'hp_cta_bg_color',
        'hp_stats_enabled', 'hp_stats_items',
        'hp_blog_enabled', 'hp_blog_title', 'hp_blog_subtitle', 'hp_blog_count',
        'hp_logos_enabled', 'hp_logos_title', 'hp_logos_items',
        'footer_col1_title', 'footer_col1_content',
        'footer_col2_title', 'footer_col2_menu',
        'footer_col3_title', 'footer_col3_menu',
        'footer_col4_title', 'footer_col4_content',
        'footer_copyright', 'footer_bg_color',
        'footer_text_color', 'footer_show_social',
    ];

    foreach ($fields as $field) {
        $val = $_POST[$field] ?? '';
        if (is_array($val)) $val = json_encode($val, JSON_UNESCAPED_UNICODE);
        setSetting($field, trim($val));
    }

    setFlash('success', 'Főoldal beállítások mentve.');
    redirect(ADMIN_URL . '/homepage-editor.php');
}

function hp($key, $default = '') {
    return getSetting($key, $default);
}
function hpJson($key, $default = []) {
    $val     = getSetting($key, '');
    if (!$val) return $default;
    $decoded = json_decode($val, true);
    return is_array($decoded) ? $decoded : $default;
}

$allMenus = db()->query("SELECT id, name FROM menus ORDER BY id");

// Quill eszköztár konfig (teljes)
$quillToolbar = json_encode([
    [['header' => [1,2,3,4,5,6,false]]],
    ['bold','italic','underline','strike'],
    [['color'=>[]], ['background'=>[]]],
    [['list'=>'ordered'],['list'=>'bullet']],
    [['indent'=>'-1'],['indent'=>'+1']],
    [['align'=>[]]],
    ['blockquote','code-block'],
    ['link','image','video'],
    [['script'=>'sub'],['script'=>'super']],
    ['clean'],
]);
?>

<!-- Quill CSS -->
<link rel="stylesheet" href="https://cdn.quilljs.com/1.3.7/quill.snow.css">
<!-- Quill Table modul -->
<style>
.ql-editor { min-height: 120px; font-size: 14px; }
.ql-toolbar.ql-snow { flex-wrap: wrap; }
.hp-quill-wrap .ql-container { border-radius: 0 0 4px 4px; }
.hp-quill-wrap .ql-toolbar  { border-radius: 4px 4px 0 0; background: #fafafa; }
</style>

<div class="page-header">
    <h2>Főoldal szerkesztő</h2>
    <div class="header-actions">
        <a href="<?= SITE_URL ?>" target="_blank" class="btn btn-secondary">🌐 Előnézet</a>
        <button form="homepageForm" type="submit" class="btn btn-primary">💾 Mentés</button>
    </div>
</div>

<div class="hp-section-nav">
    <a href="#sec-topbar">Top sáv</a>
    <a href="#sec-hero">Hero</a>
    <a href="#sec-services">Szolgáltatások</a>
    <a href="#sec-process">Folyamat</a>
    <a href="#sec-compare">Összehasonlítás</a>
    <a href="#sec-faq">GYIK</a>
    <a href="#sec-testimonials">Vélemények</a>
    <a href="#sec-cta">CTA</a>
    <a href="#sec-stats">Statisztikák</a>
    <a href="#sec-blog">Blog</a>
    <a href="#sec-logos">Logók</a>
    <a href="#sec-footer">Footer</a>
</div>

<form method="POST" id="homepageForm">
    <?= csrfField() ?>

    <!-- ══ TOP SÁV ══ -->
    <div class="hp-section" id="sec-topbar">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">📢</span>
                <h3>Top információs sáv</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_topbar_enabled" value="0">
                <input type="checkbox" name="hp_topbar_enabled" value="1"
                    <?= hp('hp_topbar_enabled','1')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="form-row-3">
                <div class="form-group">
                    <label>E-mail cím</label>
                    <input type="text" name="hp_topbar_email"
                           value="<?= e(hp('hp_topbar_email')) ?>"
                           placeholder="info@weboldal.hu">
                </div>
                <div class="form-group">
                    <label>Telefonszám</label>
                    <input type="text" name="hp_topbar_phone"
                           value="<?= e(hp('hp_topbar_phone')) ?>"
                           placeholder="+36 30 123 4567">
                </div>
                <div class="form-group">
                    <label>„Kövess minket" szöveg</label>
                    <input type="text" name="hp_topbar_social_text"
                           value="<?= e(hp('hp_topbar_social_text','Kövess minket:')) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- ══ HERO ══ -->
    <div class="hp-section" id="sec-hero">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">🎯</span>
                <h3>Hero szekció</h3>
                <span class="hp-section-badge">Mindig látható</span>
            </div>
        </div>
        <div class="hp-section-body">

            <div class="form-group">
                <label>Főcím</label>
                <input type="text" name="hp_hero_title"
                       value="<?= e(hp('hp_hero_title','Gyors, SEO-barát és Konvertáló Weboldalak')) ?>">
            </div>

            <!-- Hero alcím – Quill -->
            <div class="form-group">
                <label>Alcím / leírás</label>
                <?= quillField('hp_hero_subtitle', hp('hp_hero_subtitle'), $quillToolbar) ?>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Gomb 1 – szöveg</label>
                    <input type="text" name="hp_hero_btn_text"
                           value="<?= e(hp('hp_hero_btn_text','Ingyenes Ajánlatkérés')) ?>">
                </div>
                <div class="form-group">
                    <label>Gomb 1 – URL</label>
                    <input type="text" name="hp_hero_btn_url"
                           value="<?= e(hp('hp_hero_btn_url','#kapcsolat')) ?>">
                </div>
                <div class="form-group">
                    <label>Gomb 2 – szöveg (opcionális)</label>
                    <input type="text" name="hp_hero_btn2_text"
                           value="<?= e(hp('hp_hero_btn2_text')) ?>"
                           placeholder="Pl.: Portfólió megtekintése">
                </div>
                <div class="form-group">
                    <label>Gomb 2 – URL</label>
                    <input type="text" name="hp_hero_btn2_url"
                           value="<?= e(hp('hp_hero_btn2_url')) ?>">
                </div>
            </div>

            <!-- Hero kép -->
            <div class="form-group">
                <label>Hero kép (opcionális)</label>
                <div class="hero-image-picker">
                    <input type="hidden" name="hp_hero_image" id="heroImageId"
                           value="<?= e(hp('hp_hero_image')) ?>">
                    <div class="hero-image-preview" id="heroImagePreview">
                        <?php if (hp('hp_hero_image')): ?>
                            <?php $heroMedia = db()->queryOne("SELECT * FROM media WHERE id=?", [hp('hp_hero_image')]); ?>
                            <?php if ($heroMedia): ?>
                                <img src="<?= UPLOAD_URL . e($heroMedia['path']) ?>" alt="">
                                <button type="button" class="hero-img-remove" id="heroImageRemove">✕ Eltávolítás</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <div class="hero-img-placeholder" id="heroImagePlaceholder">
                                <span>🖼️</span>
                                <p>Nincs kép kiválasztva</p>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="btn btn-secondary" id="heroImageBtn">
                        🖼️ Kép kiválasztása médiatárból
                    </button>
                    <p class="help-text">Ha nincs kép megadva, csak a szöveges tartalom jelenik meg a hero szekcióban.</p>
                </div>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label>Háttérszín</label>
                    <div class="color-input-wrap">
                        <input type="color" name="hp_hero_bg_color"
                               value="<?= e(hp('hp_hero_bg_color','#0f172a')) ?>">
                        <input type="text" class="color-text-input"
                               value="<?= e(hp('hp_hero_bg_color','#0f172a')) ?>"
                               placeholder="#0f172a">
                    </div>
                </div>
                <div class="form-group">
                    <label>Szövegszín</label>
                    <div class="color-input-wrap">
                        <input type="color" name="hp_hero_text_color"
                               value="<?= e(hp('hp_hero_text_color','#ffffff')) ?>">
                        <input type="text" class="color-text-input"
                               value="<?= e(hp('hp_hero_text_color','#ffffff')) ?>"
                               placeholder="#ffffff">
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ SZOLGÁLTATÁSOK ══ -->
    <div class="hp-section" id="sec-services">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">🛠️</span>
                <h3>Szolgáltatások szekció</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_services_enabled" value="0">
                <input type="checkbox" name="hp_services_enabled" value="1"
                    <?= hp('hp_services_enabled','1')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szekció cím</label>
                    <input type="text" name="hp_services_title"
                           value="<?= e(hp('hp_services_title','Szolgáltatásaink')) ?>">
                </div>
                <div class="form-group">
                    <label>Szekció alcím</label>
                    <input type="text" name="hp_services_subtitle"
                           value="<?= e(hp('hp_services_subtitle')) ?>">
                </div>
            </div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Szolgáltatás kártyák</span>
                    <button type="button" class="btn btn-secondary btn-sm" id="addServiceBtn">+ Hozzáadás</button>
                </div>
                <div class="repeater-items" id="servicesItems">
                    <?php
                    $services = hpJson('hp_services_items', [
                        ['icon'=>'💻','title'=>'Egyedi Weboldal','desc'=>'Mobilbarát, modernebb látványvilág és gyors betöltés.'],
                        ['icon'=>'🛒','title'=>'WooCommerce Webshop','desc'=>'Skálázható, biztonságos és automatizált online áruházak.'],
                        ['icon'=>'🚀','title'=>'Keresőoptimalizálás','desc'=>'Technikai SEO, Schema markups és jobb Google helyezések.'],
                        ['icon'=>'🔧','title'=>'Karbantartás & Sebesség','desc'=>'Adatbázis-tisztítás, bővítményfrissítések és maximális biztonság.'],
                    ]);
                    foreach ($services as $i => $s): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview"><?= e($s['icon']??'') ?> <?= e($s['title']??'') ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-row-3">
                                    <div class="form-group">
                                        <label>Ikon (emoji)</label>
                                        <input type="text" name="hp_services_items[<?= $i ?>][icon]"
                                               value="<?= e($s['icon']??'') ?>" placeholder="💻">
                                    </div>
                                    <div class="form-group" style="grid-column:span 2;">
                                        <label>Cím</label>
                                        <input type="text" name="hp_services_items[<?= $i ?>][title]"
                                               value="<?= e($s['title']??'') ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Leírás</label>
                                    <?= quillField("hp_services_items[$i][desc]", $s['desc']??'', $quillToolbar) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ FOLYAMAT ══ -->
    <div class="hp-section" id="sec-process">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">📋</span>
                <h3>Folyamat / Hogyan dolgozunk?</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_process_enabled" value="0">
                <input type="checkbox" name="hp_process_enabled" value="1"
                    <?= hp('hp_process_enabled','1')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szekció cím</label>
                    <input type="text" name="hp_process_title"
                           value="<?= e(hp('hp_process_title','Hogyan Dolgozunk?')) ?>">
                </div>
                <div class="form-group">
                    <label>Alcím</label>
                    <input type="text" name="hp_process_subtitle"
                           value="<?= e(hp('hp_process_subtitle')) ?>">
                </div>
            </div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Folyamat lépések</span>
                    <button type="button" class="btn btn-secondary btn-sm add-repeater-btn"
                            data-target="processItems" data-prefix="hp_process_items" data-type="process">
                        + Lépés
                    </button>
                </div>
                <div class="repeater-items" id="processItems">
                    <?php
                    $steps = hpJson('hp_process_items', [
                        ['number'=>'1','title'=>'Tervezés & Igényfelmérés','desc'=>''],
                        ['number'=>'2','title'=>'Drótváz & Design','desc'=>''],
                        ['number'=>'3','title'=>'Fejlesztés & SEO','desc'=>''],
                        ['number'=>'4','title'=>'Tesztelés & Indítás','desc'=>''],
                    ]);
                    foreach ($steps as $i => $s): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview"><?= e($s['number']??'') ?>. <?= e($s['title']??'') ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label>Szám / Ikon</label>
                                        <input type="text" name="hp_process_items[<?= $i ?>][number]"
                                               value="<?= e($s['number']??'') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Lépés neve</label>
                                        <input type="text" name="hp_process_items[<?= $i ?>][title]"
                                               value="<?= e($s['title']??'') ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Leírás</label>
                                    <?= quillField("hp_process_items[$i][desc]", $s['desc']??'', $quillToolbar) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ ÖSSZEHASONLÍTÁS ══ -->
    <div class="hp-section" id="sec-compare">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">⚖️</span>
                <h3>Összehasonlítás táblázat</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_compare_enabled" value="0">
                <input type="checkbox" name="hp_compare_enabled" value="1"
                    <?= hp('hp_compare_enabled','1')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szekció cím</label>
                    <input type="text" name="hp_compare_title"
                           value="<?= e(hp('hp_compare_title','Miért a WordPress-t ajánljuk?')) ?>">
                </div>
                <div class="form-group">
                    <label>Alcím</label>
                    <input type="text" name="hp_compare_subtitle"
                           value="<?= e(hp('hp_compare_subtitle')) ?>">
                </div>
                <div class="form-group">
                    <label>1. oszlop fejléce</label>
                    <input type="text" name="hp_compare_col1_title"
                           value="<?= e(hp('hp_compare_col1_title','WordPress (Általunk preferált)')) ?>">
                </div>
                <div class="form-group">
                    <label>2. oszlop fejléce</label>
                    <input type="text" name="hp_compare_col2_title"
                           value="<?= e(hp('hp_compare_col2_title','Joomla / Egyéb zárt rendszerek')) ?>">
                </div>
            </div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Sorok</span>
                    <button type="button" class="btn btn-secondary btn-sm add-repeater-btn"
                            data-target="compareItems" data-prefix="hp_compare_rows" data-type="compare">
                        + Sor
                    </button>
                </div>
                <div class="repeater-items" id="compareItems">
                    <?php
                    $rows = hpJson('hp_compare_rows', [
                        ['feature'=>'SEO & Keresőoptimalizálás','col1'=>'Kiváló schema kódolhatóság, tiszta struktúra.','col2'=>'Bonyolultabb finomhangolási lehetőségek.'],
                        ['feature'=>'Kezelhetőség','col1'=>'Könnyen betanítható admin felület az ügyfélnek.','col2'=>'Meredekebb tanulási görbe.'],
                        ['feature'=>'Bővíthetőség','col1'=>'Hatalmas fejlesztői ökoszisztéma és egyedi pluginok.','col2'=>'Korlátozottabb modulválaszték.'],
                    ]);
                    foreach ($rows as $i => $r): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview"><?= e($r['feature']??'') ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-group">
                                    <label>Szempont neve</label>
                                    <input type="text" name="hp_compare_rows[<?= $i ?>][feature]"
                                           value="<?= e($r['feature']??'') ?>">
                                </div>
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label>1. oszlop értéke</label>
                                        <?= quillField("hp_compare_rows[$i][col1]", $r['col1']??'', $quillToolbar) ?>
                                    </div>
                                    <div class="form-group">
                                        <label>2. oszlop értéke</label>
                                        <?= quillField("hp_compare_rows[$i][col2]", $r['col2']??'', $quillToolbar) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ GYIK ══ -->
    <div class="hp-section" id="sec-faq">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">❓</span>
                <h3>GYIK – Gyakran Ismételt Kérdések</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_faq_enabled" value="0">
                <input type="checkbox" name="hp_faq_enabled" value="1"
                    <?= hp('hp_faq_enabled','1')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szekció cím</label>
                    <input type="text" name="hp_faq_title"
                           value="<?= e(hp('hp_faq_title','Gyakran Ismételt Kérdések')) ?>">
                </div>
                <div class="form-group">
                    <label>Alcím</label>
                    <input type="text" name="hp_faq_subtitle"
                           value="<?= e(hp('hp_faq_subtitle')) ?>">
                </div>
            </div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Kérdés – Válasz párok</span>
                    <button type="button" class="btn btn-secondary btn-sm add-repeater-btn"
                            data-target="faqItems" data-prefix="hp_faq_items" data-type="faq">
                        + Kérdés
                    </button>
                </div>
                <div class="repeater-items" id="faqItems">
                    <?php
                    $faqs = hpJson('hp_faq_items', [
                        ['q'=>'Mennyi idő alatt készül el a weboldal?','a'=>'Egy átlagos bemutatkozó oldal 2-3 hét...'],
                        ['q'=>'Én is tudom majd módosítani a tartalmat?','a'=>'Igen, az átadás után teljes hozzáférést kapsz...'],
                        ['q'=>'Benne van a keresőoptimalizálás (SEO) az árban?','a'=>'Az alapvető technikai SEO minden csomagunk része.'],
                        ['q'=>'Segítenek a domain és tárhely ügyintézésben?','a'=>'Természetesen, végigvezetünk a folyamaton.'],
                        ['q'=>'Mi történik az átadás után?','a'=>'Vállalunk havi szintű karbantartást...'],
                        ['q'=>'Mobilra is optimalizált lesz az oldal?','a'=>'Minden általunk készített oldal 100%-ban válaszkész.'],
                    ]);
                    foreach ($faqs as $i => $f): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview"><?= e(mb_substr($f['q']??'',0,60)) ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-group">
                                    <label>Kérdés</label>
                                    <input type="text" name="hp_faq_items[<?= $i ?>][q]"
                                           value="<?= e($f['q']??'') ?>">
                                </div>
                                <div class="form-group">
                                    <label>Válasz</label>
                                    <?= quillField("hp_faq_items[$i][a]", $f['a']??'', $quillToolbar) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ VÉLEMÉNYEK ══ -->
    <div class="hp-section" id="sec-testimonials">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">⭐</span>
                <h3>Vélemények / Testimonials</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_testimonials_enabled" value="0">
                <input type="checkbox" name="hp_testimonials_enabled" value="1"
                    <?= hp('hp_testimonials_enabled','1')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szekció cím</label>
                    <input type="text" name="hp_testimonials_title"
                           value="<?= e(hp('hp_testimonials_title','Ügyfeleink mondták')) ?>">
                </div>
                <div class="form-group">
                    <label>Alcím</label>
                    <input type="text" name="hp_testimonials_subtitle"
                           value="<?= e(hp('hp_testimonials_subtitle')) ?>">
                </div>
            </div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Vélemény kártyák</span>
                    <button type="button" class="btn btn-secondary btn-sm add-repeater-btn"
                            data-target="testimonialItems" data-prefix="hp_testimonials_items" data-type="testimonial">
                        + Vélemény
                    </button>
                </div>
                <div class="repeater-items" id="testimonialItems">
                    <?php
                    $testimonials = hpJson('hp_testimonials_items', [
                        ['name'=>'Kovács Péter','stars'=>'5','text'=>'"Gyors, precíz és a SEO beállítások után az oldalunk végre megjelent a találati lista élén!"','role'=>''],
                        ['name'=>'Nagy Eszter','stars'=>'5','text'=>'"A WooCommerce áruházunk átalakítása után érezhetően nőtt a konverzió."','role'=>''],
                        ['name'=>'Szabó Gábor','stars'=>'5','text'=>'"Szakmailag kiemelkedő támogatás."','role'=>''],
                    ]);
                    foreach ($testimonials as $i => $t): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview">⭐ <?= e($t['name']??'') ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label>Név</label>
                                        <input type="text" name="hp_testimonials_items[<?= $i ?>][name]"
                                               value="<?= e($t['name']??'') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Csillagok (1-5)</label>
                                        <select name="hp_testimonials_items[<?= $i ?>][stars]">
                                            <?php for($s=5;$s>=1;$s--): ?>
                                                <option value="<?= $s ?>" <?= ($t['stars']??5)==$s?'selected':''?>>
                                                    <?= str_repeat('⭐',$s) ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Vélemény szövege</label>
                                    <?= quillField("hp_testimonials_items[$i][text]", $t['text']??'', $quillToolbar) ?>
                                </div>
                                <div class="form-group">
                                    <label>Pozíció / Cég (opcionális)</label>
                                    <input type="text" name="hp_testimonials_items[<?= $i ?>][role]"
                                           value="<?= e($t['role']??'') ?>" placeholder="Pl.: CEO">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ CTA ══ -->
    <div class="hp-section" id="sec-cta">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">📣</span>
                <h3>CTA – Cselekvésre ösztönzés</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_cta_enabled" value="0">
                <input type="checkbox" name="hp_cta_enabled" value="1"
                    <?= hp('hp_cta_enabled','0')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="hp-optional-notice">💡 Opcionális szekció</div>
            <div class="form-group">
                <label>Cím</label>
                <input type="text" name="hp_cta_title"
                       value="<?= e(hp('hp_cta_title')) ?>"
                       placeholder="Készen állsz egy profi weboldalra?">
            </div>
            <div class="form-group">
                <label>Alcím / leírás</label>
                <?= quillField('hp_cta_subtitle', hp('hp_cta_subtitle'), $quillToolbar) ?>
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label>Gomb szövege</label>
                    <input type="text" name="hp_cta_btn_text"
                           value="<?= e(hp('hp_cta_btn_text','Kapcsolatfelvétel')) ?>">
                </div>
                <div class="form-group">
                    <label>Gomb URL</label>
                    <input type="text" name="hp_cta_btn_url"
                           value="<?= e(hp('hp_cta_btn_url','#kapcsolat')) ?>">
                </div>
            </div>
            <div class="form-group">
                <label>Háttérszín</label>
                <div class="color-input-wrap">
                    <input type="color" name="hp_cta_bg_color"
                           value="<?= e(hp('hp_cta_bg_color','#2271b1')) ?>">
                    <input type="text" class="color-text-input"
                           value="<?= e(hp('hp_cta_bg_color','#2271b1')) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- ══ STATISZTIKÁK ══ -->
    <div class="hp-section" id="sec-stats">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">📊</span>
                <h3>Statisztikák / Számok</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_stats_enabled" value="0">
                <input type="checkbox" name="hp_stats_enabled" value="1"
                    <?= hp('hp_stats_enabled','0')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="hp-optional-notice">💡 Opcionális szekció</div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Statisztika kártyák</span>
                    <button type="button" class="btn btn-secondary btn-sm add-repeater-btn"
                            data-target="statsItems" data-prefix="hp_stats_items" data-type="stats">
                        + Hozzáadás
                    </button>
                </div>
                <div class="repeater-items" id="statsItems">
                    <?php
                    $stats = hpJson('hp_stats_items', [
                        ['number'=>'120+','label'=>'Elkészített weboldal'],
                        ['number'=>'8 év','label'=>'Szakmai tapasztalat'],
                        ['number'=>'98%','label'=>'Elégedett ügyfél'],
                        ['number'=>'24h','label'=>'Átlagos válaszidő'],
                    ]);
                    foreach ($stats as $i => $st): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview"><?= e($st['number']??'') ?> – <?= e($st['label']??'') ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label>Szám / Érték</label>
                                        <input type="text" name="hp_stats_items[<?= $i ?>][number]"
                                               value="<?= e($st['number']??'') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Felirat</label>
                                        <input type="text" name="hp_stats_items[<?= $i ?>][label]"
                                               value="<?= e($st['label']??'') ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ BLOG ══ -->
    <div class="hp-section" id="sec-blog">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">📰</span>
                <h3>Legújabb bejegyzések</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_blog_enabled" value="0">
                <input type="checkbox" name="hp_blog_enabled" value="1"
                    <?= hp('hp_blog_enabled','0')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="hp-optional-notice">💡 Automatikusan a legújabb bejegyzéseket jeleníti meg.</div>
            <div class="form-row-3">
                <div class="form-group">
                    <label>Szekció cím</label>
                    <input type="text" name="hp_blog_title"
                           value="<?= e(hp('hp_blog_title','Legújabb írásaink')) ?>">
                </div>
                <div class="form-group">
                    <label>Alcím</label>
                    <input type="text" name="hp_blog_subtitle"
                           value="<?= e(hp('hp_blog_subtitle')) ?>">
                </div>
                <div class="form-group">
                    <label>Darabszám</label>
                    <input type="number" name="hp_blog_count"
                           value="<?= e(hp('hp_blog_count','3')) ?>"
                           min="1" max="12" style="width:80px;">
                </div>
            </div>
        </div>
    </div>

    <!-- ══ LOGÓK ══ -->
    <div class="hp-section" id="sec-logos">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">🏷️</span>
                <h3>Partner / Referencia logók</h3>
            </div>
            <label class="toggle-switch">
                <input type="hidden"   name="hp_logos_enabled" value="0">
                <input type="checkbox" name="hp_logos_enabled" value="1"
                    <?= hp('hp_logos_enabled','0')=='1'?'checked':'' ?>>
                <span class="toggle-slider"></span>
            </label>
        </div>
        <div class="hp-section-body">
            <div class="hp-optional-notice">💡 Opcionális szekció</div>
            <div class="form-group">
                <label>Szekció felirat</label>
                <input type="text" name="hp_logos_title"
                       value="<?= e(hp('hp_logos_title','Akikkel már együtt dolgoztunk')) ?>">
            </div>
            <div class="repeater-wrap">
                <div class="repeater-header">
                    <span>Logók</span>
                    <button type="button" class="btn btn-secondary btn-sm add-repeater-btn"
                            data-target="logosItems" data-prefix="hp_logos_items" data-type="logo">
                        + Logó
                    </button>
                </div>
                <div class="repeater-items" id="logosItems">
                    <?php foreach (hpJson('hp_logos_items',[]) as $i => $l): ?>
                        <div class="repeater-item">
                            <div class="repeater-item-bar">
                                <span class="repeater-drag">⠿</span>
                                <span class="repeater-item-preview"><?= e($l['name']??'Logó') ?></span>
                                <button type="button" class="repeater-toggle">▼</button>
                                <button type="button" class="repeater-remove">✕</button>
                            </div>
                            <div class="repeater-item-body">
                                <div class="form-row-2">
                                    <div class="form-group">
                                        <label>Partner neve</label>
                                        <input type="text" name="hp_logos_items[<?= $i ?>][name]"
                                               value="<?= e($l['name']??'') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>Logó kép URL</label>
                                        <input type="text" name="hp_logos_items[<?= $i ?>][img]"
                                               value="<?= e($l['img']??'') ?>">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Link (opcionális)</label>
                                    <input type="text" name="hp_logos_items[<?= $i ?>][url]"
                                           value="<?= e($l['url']??'') ?>">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ══ FOOTER ══ -->
    <div class="hp-section" id="sec-footer">
        <div class="hp-section-header">
            <div class="hp-section-title">
                <span class="hp-section-icon">🦶</span>
                <h3>Footer (lábléc)</h3>
                <span class="hp-section-badge">Mindig látható</span>
            </div>
        </div>
        <div class="hp-section-body">

            <div class="footer-style-row">
                <div class="form-group">
                    <label>Háttérszín</label>
                    <div class="color-input-wrap">
                        <input type="color" name="footer_bg_color"
                               value="<?= e(hp('footer_bg_color','#0f172a')) ?>">
                        <input type="text" class="color-text-input"
                               value="<?= e(hp('footer_bg_color','#0f172a')) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Szövegszín</label>
                    <div class="color-input-wrap">
                        <input type="color" name="footer_text_color"
                               value="<?= e(hp('footer_text_color','#94a3b8')) ?>">
                        <input type="text" class="color-text-input"
                               value="<?= e(hp('footer_text_color','#94a3b8')) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="checkbox-label">
                        <input type="checkbox" name="footer_show_social" value="1"
                               <?= hp('footer_show_social','1')=='1'?'checked':'' ?>>
                        Közösségi ikonok megjelenítése
                    </label>
                </div>
            </div>

            <div class="footer-columns-grid">
                <!-- 1. oszlop -->
                <div class="footer-col-box">
                    <div class="footer-col-label">1. oszlop – Bemutatkozás</div>
                    <div class="form-group">
                        <label>Cím</label>
                        <input type="text" name="footer_col1_title"
                               value="<?= e(hp('footer_col1_title')) ?>" placeholder="WebStudio">
                    </div>
                    <div class="form-group">
                        <label>Tartalom</label>
                        <?= quillField('footer_col1_content', hp('footer_col1_content'), $quillToolbar) ?>
                    </div>
                </div>
                <!-- 2. oszlop -->
                <div class="footer-col-box">
                    <div class="footer-col-label">2. oszlop – Navigáció</div>
                    <div class="form-group">
                        <label>Cím</label>
                        <input type="text" name="footer_col2_title"
                               value="<?= e(hp('footer_col2_title','Navigáció')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Menü</label>
                        <select name="footer_col2_menu">
                            <option value="">— Nincs —</option>
                            <?php foreach ($allMenus as $m): ?>
                                <option value="<?= $m['id'] ?>"
                                    <?= hp('footer_col2_menu')==$m['id']?'selected':'' ?>>
                                    <?= e($m['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <!-- 3. oszlop -->
                <div class="footer-col-box">
                    <div class="footer-col-label">3. oszlop – Szolgáltatások</div>
                    <div class="form-group">
                        <label>Cím</label>
                        <input type="text" name="footer_col3_title"
                               value="<?= e(hp('footer_col3_title','Szolgáltatások')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Menü</label>
                        <select name="footer_col3_menu">
                            <option value="">— Nincs —</option>
                            <?php foreach ($allMenus as $m): ?>
                                <option value="<?= $m['id'] ?>"
                                    <?= hp('footer_col3_menu')==$m['id']?'selected':'' ?>>
                                    <?= e($m['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <!-- 4. oszlop -->
                <div class="footer-col-box">
                    <div class="footer-col-label">4. oszlop – Kapcsolat</div>
                    <div class="form-group">
                        <label>Cím</label>
                        <input type="text" name="footer_col4_title"
                               value="<?= e(hp('footer_col4_title','Elérhetőség')) ?>">
                    </div>
                    <div class="form-group">
                        <label>Tartalom</label>
                        <?= quillField('footer_col4_content', hp('footer_col4_content'), $quillToolbar) ?>
                    </div>
                </div>
            </div>

            <!-- Copyright -->
            <div class="footer-copyright-box">
                <div class="footer-col-label">Copyright sor</div>
                <div class="form-group">
                    <label>Copyright szöveg</label>
                    <input type="text" name="footer_copyright"
                           value="<?= e(hp('footer_copyright','© '.date('Y').' WebStudio. Minden jog fenntartva.')) ?>">
                    <p class="help-text">Használhatod a <code>{year}</code> taget az aktuális évhez.</p>
                </div>
            </div>
        </div>
    </div>

    <div style="display:flex;justify-content:flex-end;padding:20px 0;">
        <button type="submit" class="btn btn-primary btn-lg">💾 Összes beállítás mentése</button>
    </div>

</form>

<!-- Médiatár modal -->
<div class="modal" id="mediaModal" style="display:none;">
    <div class="modal-overlay" id="mediaModalOverlay"></div>
    <div class="modal-box modal-lg">
        <div class="modal-header">
            <h3>Kép kiválasztása</h3>
            <button class="modal-close" id="mediaModalClose">✕</button>
        </div>
        <div class="modal-body">
            <div class="media-grid" id="mediaGrid"></div>
        </div>
    </div>
</div>

<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script>
const UPLOAD_URL = '<?= UPLOAD_URL ?>';
const API_URL    = '<?= SITE_URL ?>/api/media.php';

// ── Quill inicializálás ───────────────────────────────────
const quillInstances = {};
const toolbarOptions = <?= $quillToolbar ?>;

document.querySelectorAll('.hp-quill-editor').forEach(function(editorDiv) {
    const id       = editorDiv.id;
    const textarea = document.getElementById('textarea_' + id);

    const quill = new Quill(editorDiv, {
        theme:   'snow',
        modules: { toolbar: toolbarOptions }
    });

    if (textarea && textarea.value) {
        quill.clipboard.dangerouslyPasteHTML(textarea.value);
    }

    quillInstances[id] = quill;
});

// ── Form submit – quill -> textarea ──────────────────────
document.getElementById('homepageForm').addEventListener('submit', function() {
    Object.entries(quillInstances).forEach(([id, quill]) => {
        const textarea = document.getElementById('textarea_' + id);
        if (textarea) textarea.value = quill.root.innerHTML;
    });
    // Szín text inputok nevének törlése
    document.querySelectorAll('.color-text-input').forEach(el => el.name = '');
});

// ── Toggle kapcsolók ──────────────────────────────────────
document.querySelectorAll('.toggle-switch input[type=checkbox]').forEach(cb => {
    const applyOpacity = () => {
        const body = cb.closest('.hp-section')?.querySelector('.hp-section-body');
        if (body) body.style.opacity = cb.checked ? '1' : '0.4';
    };
    cb.addEventListener('change', applyOpacity);
    applyOpacity();
});

// ── Repeater toggle / remove ──────────────────────────────
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('repeater-toggle')) {
        const item = e.target.closest('.repeater-item');
        const body = item.querySelector('.repeater-item-body');
        const open = body.style.display !== 'none';
        body.style.display   = open ? 'none' : 'block';
        e.target.textContent = open ? '▼' : '▲';

        // Quill init ha még nem volt
        if (!open) {
            item.querySelectorAll('.hp-quill-editor').forEach(editorDiv => {
                if (!quillInstances[editorDiv.id]) {
                    const textarea = document.getElementById('textarea_' + editorDiv.id);
                    const quill    = new Quill(editorDiv, {
                        theme: 'snow',
                        modules: { toolbar: toolbarOptions }
                    });
                    if (textarea?.value) quill.clipboard.dangerouslyPasteHTML(textarea.value);
                    quillInstances[editorDiv.id] = quill;
                }
            });
        }
    }
    if (e.target.classList.contains('repeater-remove')) {
        if (confirm('Törlöd ezt az elemet?')) {
            e.target.closest('.repeater-item').remove();
        }
    }
});

// ── Általános repeater hozzáadás ──────────────────────────
let globalRepeaterIdx = Date.now();

document.querySelectorAll('.add-repeater-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        const list   = document.getElementById(this.dataset.target);
        const prefix = this.dataset.prefix;
        const type   = this.dataset.type || 'generic';
        addRepeaterItem(list, prefix, type, globalRepeaterIdx++);
    });
});

function addRepeaterItem(list, prefix, type, idx) {
    const div = document.createElement('div');
    div.className = 'repeater-item';

    let bodyHtml = '';

    if (type === 'process') {
        bodyHtml = `
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szám / Ikon</label>
                    <input type="text" name="${prefix}[${idx}][number]">
                </div>
                <div class="form-group">
                    <label>Lépés neve</label>
                    <input type="text" name="${prefix}[${idx}][title]">
                </div>
            </div>
            <div class="form-group">
                <label>Leírás</label>
                ${makeQuillHtml(prefix + '[' + idx + '][desc]', idx + '_desc', '')}
            </div>`;
    } else if (type === 'faq') {
        bodyHtml = `
            <div class="form-group">
                <label>Kérdés</label>
                <input type="text" name="${prefix}[${idx}][q]">
            </div>
            <div class="form-group">
                <label>Válasz</label>
                ${makeQuillHtml(prefix + '[' + idx + '][a]', idx + '_a', '')}
            </div>`;
    } else if (type === 'compare') {
        bodyHtml = `
            <div class="form-group">
                <label>Szempont neve</label>
                <input type="text" name="${prefix}[${idx}][feature]">
            </div>
            <div class="form-row-2">
                <div class="form-group">
                    <label>1. oszlop értéke</label>
                    ${makeQuillHtml(prefix + '[' + idx + '][col1]', idx + '_col1', '')}
                </div>
                <div class="form-group">
                    <label>2. oszlop értéke</label>
                    ${makeQuillHtml(prefix + '[' + idx + '][col2]', idx + '_col2', '')}
                </div>
            </div>`;
    } else if (type === 'testimonial') {
        bodyHtml = `
            <div class="form-row-2">
                <div class="form-group">
                    <label>Név</label>
                    <input type="text" name="${prefix}[${idx}][name]">
                </div>
                <div class="form-group">
                    <label>Csillagok</label>
                    <select name="${prefix}[${idx}][stars]">
                        <option value="5">⭐⭐⭐⭐⭐</option>
                        <option value="4">⭐⭐⭐⭐</option>
                        <option value="3">⭐⭐⭐</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Vélemény szövege</label>
                ${makeQuillHtml(prefix + '[' + idx + '][text]', idx + '_text', '')}
            </div>
            <div class="form-group">
                <label>Pozíció / Cég</label>
                <input type="text" name="${prefix}[${idx}][role]">
            </div>`;
    } else if (type === 'stats') {
        bodyHtml = `
            <div class="form-row-2">
                <div class="form-group">
                    <label>Szám / Érték</label>
                    <input type="text" name="${prefix}[${idx}][number]" placeholder="120+">
                </div>
                <div class="form-group">
                    <label>Felirat</label>
                    <input type="text" name="${prefix}[${idx}][label]">
                </div>
            </div>`;
    } else if (type === 'logo') {
        bodyHtml = `
            <div class="form-row-2">
                <div class="form-group">
                    <label>Partner neve</label>
                    <input type="text" name="${prefix}[${idx}][name]">
                </div>
                <div class="form-group">
                    <label>Logó kép URL</label>
                    <input type="text" name="${prefix}[${idx}][img]">
                </div>
            </div>
            <div class="form-group">
                <label>Link</label>
                <input type="text" name="${prefix}[${idx}][url]">
            </div>`;
    } else {
        bodyHtml = `
            <div class="form-row-2">
                <div class="form-group">
                    <label>Cím</label>
                    <input type="text" name="${prefix}[${idx}][title]">
                </div>
                <div class="form-group">
                    <label>Leírás</label>
                    ${makeQuillHtml(prefix + '[' + idx + '][desc]', idx + '_desc', '')}
                </div>
            </div>`;
    }

    div.innerHTML = `
        <div class="repeater-item-bar">
            <span class="repeater-drag">⠿</span>
            <span class="repeater-item-preview">Új elem</span>
            <button type="button" class="repeater-toggle">▼</button>
            <button type="button" class="repeater-remove">✕</button>
        </div>
        <div class="repeater-item-body" style="display:none;">${bodyHtml}</div>`;

    list.appendChild(div);
}

// ── Szolgáltatás hozzáadás ────────────────────────────────
document.getElementById('addServiceBtn')?.addEventListener('click', function() {
    const list = document.getElementById('servicesItems');
    const idx  = globalRepeaterIdx++;
    const div  = document.createElement('div');
    div.className = 'repeater-item';
    div.innerHTML = `
        <div class="repeater-item-bar">
            <span class="repeater-drag">⠿</span>
            <span class="repeater-item-preview">Új szolgáltatás</span>
            <button type="button" class="repeater-toggle">▼</button>
            <button type="button" class="repeater-remove">✕</button>
        </div>
        <div class="repeater-item-body" style="display:none;">
            <div class="form-row-3">
                <div class="form-group">
                    <label>Ikon (emoji)</label>
                    <input type="text" name="hp_services_items[${idx}][icon]" placeholder="💻">
                </div>
                <div class="form-group" style="grid-column:span 2;">
                    <label>Cím</label>
                    <input type="text" name="hp_services_items[${idx}][title]">
                </div>
            </div>
            <div class="form-group">
                <label>Leírás</label>
                ${makeQuillHtml('hp_services_items[' + idx + '][desc]', idx + '_desc', '')}
            </div>
        </div>`;
    list.appendChild(div);
});

// ── Quill HTML generáló (JS) ──────────────────────────────
function makeQuillHtml(name, uid, value) {
    const safeId = 'qeditor_' + String(uid).replace(/[^a-z0-9]/gi,'_');
    return `
        <div class="hp-quill-wrap">
            <div class="hp-quill-editor" id="${safeId}"></div>
            <textarea id="textarea_${safeId}" name="${name}"
                      style="display:none;">${escHtml(value)}</textarea>
        </div>`;
}

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ── Hero kép kiválasztó ───────────────────────────────────
document.getElementById('heroImageBtn')?.addEventListener('click', () => {
    document.getElementById('mediaModal').style.display = 'flex';
    loadMediaGrid();
});
document.getElementById('mediaModalClose')?.addEventListener('click', () => {
    document.getElementById('mediaModal').style.display = 'none';
});
document.getElementById('mediaModalOverlay')?.addEventListener('click', () => {
    document.getElementById('mediaModal').style.display = 'none';
});
document.getElementById('heroImageRemove')?.addEventListener('click', function() {
    document.getElementById('heroImageId').value = '';
    document.getElementById('heroImagePreview').innerHTML = `
        <div class="hero-img-placeholder" id="heroImagePlaceholder">
            <span>🖼️</span><p>Nincs kép kiválasztva</p>
        </div>`;
});

function loadMediaGrid() {
    fetch(`${API_URL}?action=list&type=image`)
    .then(r => r.json())
    .then(data => {
        const grid = document.getElementById('mediaGrid');
        grid.innerHTML = '';
        (data.items || []).forEach(item => {
            const div = document.createElement('div');
            div.className = 'media-grid-item';
            div.innerHTML = `<img src="${UPLOAD_URL}${item.path}" alt="">`;
            div.addEventListener('click', () => {
                document.getElementById('heroImageId').value = item.id;
                document.getElementById('heroImagePreview').innerHTML = `
                    <img src="${UPLOAD_URL}${item.path}" alt="" style="max-height:200px;border-radius:4px;">
                    <button type="button" class="hero-img-remove" id="heroImageRemove">✕ Eltávolítás</button>`;
                document.getElementById('heroImageRemove')?.addEventListener('click', function() {
                    document.getElementById('heroImageId').value = '';
                    document.getElementById('heroImagePreview').innerHTML = `
                        <div class="hero-img-placeholder"><span>🖼️</span><p>Nincs kép kiválasztva</p></div>`;
                });
                document.getElementById('mediaModal').style.display = 'none';
            });
            grid.appendChild(div);
        });
    });
}

// ── Szín szinkron ─────────────────────────────────────────
document.querySelectorAll('input[type=color]').forEach(picker => {
    const text = picker.nextElementSibling;
    picker.addEventListener('input', () => { if(text) text.value = picker.value; });
    if (text) text.addEventListener('input', () => {
        if (/^#[0-9a-f]{6}$/i.test(text.value)) picker.value = text.value;
    });
});

// ── Szekció nav smooth scroll ─────────────────────────────
document.querySelectorAll('.hp-section-nav a').forEach(a => {
    a.addEventListener('click', function(e) {
        e.preventDefault();
        document.querySelector(this.getAttribute('href'))
            ?.scrollIntoView({ behavior:'smooth', block:'start' });
        document.querySelectorAll('.hp-section-nav a').forEach(x => x.classList.remove('active'));
        this.classList.add('active');
    });
});
</script>

<?php require_once __DIR__ . '/layout/footer.php'; ?>