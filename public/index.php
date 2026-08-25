<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/helpers.php';

// Főoldal adatok betöltése
function hp($key, $default = '') { return getSetting($key, $default); }
function hpJson($key, $default = []) {
    $v = getSetting($key, '');
    if (!$v) return $default;
    $d = json_decode($v, true);
    return is_array($d) ? $d : $default;
}

// Blog szekció bejegyzések
$blogEnabled = hp('hp_blog_enabled') == '1';
$blogPosts   = [];
if ($blogEnabled) {
    $blogCount = (int)hp('hp_blog_count', 3);
    $blogPosts = db()->query(
        "SELECT p.*, u.username, u.first_name, u.last_name,
                m.path as featured_path
         FROM posts p
         LEFT JOIN users u ON p.author_id = u.id
         LEFT JOIN media m ON p.featured_image = m.id
         WHERE p.type='post' AND p.status='published'
         ORDER BY p.published_at DESC
         LIMIT ?",
        [$blogCount]
    );
}

// Menük lekérése
function getMenuItems(int $menuId): array {
    if (!$menuId) return [];
    return db()->query(
        "SELECT * FROM menu_items WHERE menu_id=? ORDER BY `order` ASC",
        [$menuId]
    );
}

function renderMenu(array $items, int $parentId = 0, string $class = ''): string {
    $html     = '';
    $children = array_filter($items, fn($i) => (int)($i['parent_id'] ?? 0) === $parentId);
    if (empty($children)) return '';
    $html .= '<ul' . ($class ? ' class="' . $class . '"' : '') . '>';
    foreach ($children as $item) {
        $sub   = renderMenu($items, $item['id'], 'sub-menu');
        $html .= '<li' . ($sub ? ' class="has-children"' : '') . '>';
        $html .= '<a href="' . e($item['url']) . '">' . e($item['title']) . '</a>';
        $html .= $sub;
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

// Főmenü
$primaryMenu = db()->queryOne("SELECT id FROM menus WHERE location='primary'");
$primaryItems = $primaryMenu ? getMenuItems($primaryMenu['id']) : [];

// Footer menük
$footerCol2MenuId = (int)hp('footer_col2_menu');
$footerCol3MenuId = (int)hp('footer_col3_menu');
$footerCol2Items  = getMenuItems($footerCol2MenuId);
$footerCol3Items  = getMenuItems($footerCol3MenuId);

// Hero kép
$heroImageId   = (int)hp('hp_hero_image');
$heroImagePath = '';
if ($heroImageId) {
    $heroMedia = db()->queryOne("SELECT path FROM media WHERE id=?", [$heroImageId]);
    if ($heroMedia) $heroImagePath = UPLOAD_URL . $heroMedia['path'];
}

// Social linkek a topbárhoz
$socials = [
    'facebook'  => hp('contact_facebook'),
    'instagram' => hp('contact_instagram'),
    'linkedin'  => hp('contact_linkedin'),
    'youtube'   => hp('contact_youtube'),
    'tiktok'    => hp('contact_tiktok'),
    'twitter'   => hp('contact_twitter'),
];

$siteName    = hp('site_name', SITE_NAME);
$siteDesc    = hp('site_description', '');
$footerBg    = hp('footer_bg_color', '#0f172a');
$footerColor = hp('footer_text_color', '#94a3b8');
$copyright   = str_replace('{year}', date('Y'), hp('footer_copyright', '© ' . date('Y') . ' ' . $siteName));
?>
<!DOCTYPE html>
<html lang="hu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($siteName) ?><?= $siteDesc ? ' – ' . e($siteDesc) : '' ?></title>
    <meta name="description" content="<?= e($siteDesc) ?>">
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/frontend.css">
</head>
<body>

<?php if (hp('hp_topbar_enabled', '1') == '1'): ?>
<!-- TOP SÁV -->
<div class="topbar-info">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <?php if (hp('hp_topbar_email')): ?>
                <a href="mailto:<?= e(hp('hp_topbar_email')) ?>">
                    ✉️ <?= e(hp('hp_topbar_email')) ?>
                </a>
            <?php endif; ?>
            <?php if (hp('hp_topbar_phone')): ?>
                <a href="tel:<?= e(preg_replace('/\s+/','',(hp('hp_topbar_phone')))) ?>">
                    📞 <?= e(hp('hp_topbar_phone')) ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="topbar-right">
            <?php if (array_filter($socials)): ?>
                <span><?= e(hp('hp_topbar_social_text','Kövess minket:')) ?></span>
                <?php foreach ($socials as $platform => $url): ?>
                    <?php if ($url): ?>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener"
                           class="topbar-social"><?= e(ucfirst($platform)) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- HEADER / NAVIGÁCIÓ -->
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= SITE_URL ?>" class="site-logo">
            <?= e($siteName) ?>
        </a>
        <nav class="site-nav" id="siteNav">
            <?= renderMenu($primaryItems, 0, 'nav-menu') ?>
        </nav>
        <button class="nav-toggle" id="navToggle" aria-label="Menü">☰</button>
    </div>
</header>

<!-- HERO SZEKCIÓ -->
<section class="hero-section"
         style="background-color:<?= e(hp('hp_hero_bg_color','#0f172a')) ?>;
                color:<?= e(hp('hp_hero_text_color','#ffffff')) ?>;">
    <div class="container hero-inner <?= $heroImagePath ? 'hero-has-image' : '' ?>">
        <div class="hero-content">
            <h1 class="hero-title"><?= e(hp('hp_hero_title')) ?></h1>
            <?php if (hp('hp_hero_subtitle')): ?>
                <div class="hero-subtitle"><?= hp('hp_hero_subtitle') ?></div>
            <?php endif; ?>
            <div class="hero-buttons">
                <?php if (hp('hp_hero_btn_text')): ?>
                    <a href="<?= e(hp('hp_hero_btn_url','#')) ?>" class="btn-hero-primary">
                        <?= e(hp('hp_hero_btn_text')) ?>
                    </a>
                <?php endif; ?>
                <?php if (hp('hp_hero_btn2_text')): ?>
                    <a href="<?= e(hp('hp_hero_btn2_url','#')) ?>" class="btn-hero-secondary">
                        <?= e(hp('hp_hero_btn2_text')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($heroImagePath): ?>
            <div class="hero-image">
                <img src="<?= e($heroImagePath) ?>" alt="<?= e(hp('hp_hero_title')) ?>">
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if (hp('hp_stats_enabled') == '1'):
    $statsItems = hpJson('hp_stats_items');
    if (!empty($statsItems)): ?>
<!-- STATISZTIKÁK -->
<section class="stats-section">
    <div class="container stats-grid">
        <?php foreach ($statsItems as $stat): ?>
            <div class="stat-item">
                <div class="stat-number"><?= e($stat['number'] ?? '') ?></div>
                <div class="stat-label"><?= e($stat['label'] ?? '') ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; endif; ?>

<?php if (hp('hp_services_enabled','1') == '1'):
    $services = hpJson('hp_services_items');
    if (!empty($services)): ?>
<!-- SZOLGÁLTATÁSOK -->
<section class="services-section section">
    <div class="container">
        <div class="section-header">
            <h2><?= e(hp('hp_services_title','Szolgáltatásaink')) ?></h2>
            <?php if (hp('hp_services_subtitle')): ?>
                <p><?= e(hp('hp_services_subtitle')) ?></p>
            <?php endif; ?>
        </div>
        <div class="services-grid">
            <?php foreach ($services as $s): ?>
                <div class="service-card">
                    <?php if (!empty($s['icon'])): ?>
                        <div class="service-icon"><?= e($s['icon']) ?></div>
                    <?php endif; ?>
                    <h3><?= e($s['title'] ?? '') ?></h3>
                    <?php if (!empty($s['desc'])): ?>
                        <div class="service-desc"><?= $s['desc'] ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php if (hp('hp_process_enabled','1') == '1'):
    $steps = hpJson('hp_process_items');
    if (!empty($steps)): ?>
<!-- FOLYAMAT -->
<section class="process-section section section-alt">
    <div class="container">
        <div class="section-header">
            <h2><?= e(hp('hp_process_title','Hogyan Dolgozunk?')) ?></h2>
            <?php if (hp('hp_process_subtitle')): ?>
                <p><?= e(hp('hp_process_subtitle')) ?></p>
            <?php endif; ?>
        </div>
        <div class="process-grid">
            <?php foreach ($steps as $step): ?>
                <div class="process-step">
                    <div class="process-number"><?= e($step['number'] ?? '') ?></div>
                    <h3><?= e($step['title'] ?? '') ?></h3>
                    <?php if (!empty($step['desc'])): ?>
                        <div class="process-desc"><?= $step['desc'] ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php if (hp('hp_compare_enabled','1') == '1'):
    $rows = hpJson('hp_compare_rows');
    if (!empty($rows)): ?>
<!-- ÖSSZEHASONLÍTÁS -->
<section class="compare-section section">
    <div class="container">
        <div class="section-header">
            <h2><?= e(hp('hp_compare_title')) ?></h2>
            <?php if (hp('hp_compare_subtitle')): ?>
                <p><?= e(hp('hp_compare_subtitle')) ?></p>
            <?php endif; ?>
        </div>
        <div class="compare-table-wrap">
            <table class="compare-table">
                <thead>
                    <tr>
                        <th>Szempont</th>
                        <th><?= e(hp('hp_compare_col1_title')) ?></th>
                        <th><?= e(hp('hp_compare_col2_title')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><strong><?= e($row['feature'] ?? '') ?></strong></td>
                            <td><?= $row['col1'] ?? '' ?></td>
                            <td><?= $row['col2'] ?? '' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php if (hp('hp_faq_enabled','1') == '1'):
    $faqs = hpJson('hp_faq_items');
    if (!empty($faqs)): ?>
<!-- GYIK -->
<section class="faq-section section section-alt">
    <div class="container">
        <div class="section-header">
            <h2><?= e(hp('hp_faq_title','Gyakran Ismételt Kérdések')) ?></h2>
            <?php if (hp('hp_faq_subtitle')): ?>
                <p><?= e(hp('hp_faq_subtitle')) ?></p>
            <?php endif; ?>
        </div>
        <div class="faq-grid">
            <?php foreach ($faqs as $i => $faq): ?>
                <div class="faq-item" id="faq-<?= $i ?>">
                    <button class="faq-question" onclick="toggleFaq(<?= $i ?>)">
                        <?= e($faq['q'] ?? '') ?>
                        <span class="faq-arrow">▼</span>
                    </button>
                    <div class="faq-answer" id="faq-answer-<?= $i ?>">
                        <?= $faq['a'] ?? '' ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php if (hp('hp_testimonials_enabled','1') == '1'):
    $testimonials = hpJson('hp_testimonials_items');
    if (!empty($testimonials)): ?>
<!-- VÉLEMÉNYEK -->
<section class="testimonials-section section">
    <div class="container">
        <div class="section-header">
            <h2><?= e(hp('hp_testimonials_title','Ügyfeleink mondták')) ?></h2>
            <?php if (hp('hp_testimonials_subtitle')): ?>
                <p><?= e(hp('hp_testimonials_subtitle')) ?></p>
            <?php endif; ?>
        </div>
        <div class="testimonials-grid">
            <?php foreach ($testimonials as $t): ?>
                <div class="testimonial-card">
                    <div class="testimonial-stars">
                        <?= str_repeat('★', (int)($t['stars'] ?? 5)) ?>
                        <?= str_repeat('☆', max(0, 5 - (int)($t['stars'] ?? 5))) ?>
                    </div>
                    <div class="testimonial-text"><?= $t['text'] ?? '' ?></div>
                    <div class="testimonial-author">
                        <strong><?= e($t['name'] ?? '') ?></strong>
                        <?php if (!empty($t['role'])): ?>
                            <span><?= e($t['role']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<?php if (hp('hp_cta_enabled') == '1'): ?>
<!-- CTA -->
<section class="cta-section"
         style="background:<?= e(hp('hp_cta_bg_color','#2271b1')) ?>;">
    <div class="container cta-inner">
        <div class="cta-text">
            <h2><?= e(hp('hp_cta_title')) ?></h2>
            <?php if (hp('hp_cta_subtitle')): ?>
                <div><?= hp('hp_cta_subtitle') ?></div>
            <?php endif; ?>
        </div>
        <?php if (hp('hp_cta_btn_text')): ?>
            <a href="<?= e(hp('hp_cta_btn_url','#')) ?>" class="btn-cta">
                <?= e(hp('hp_cta_btn_text')) ?>
            </a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($blogEnabled && !empty($blogPosts)): ?>
<!-- BLOG -->
<section class="blog-section section section-alt">
    <div class="container">
        <div class="section-header">
            <h2><?= e(hp('hp_blog_title','Legújabb írásaink')) ?></h2>
            <?php if (hp('hp_blog_subtitle')): ?>
                <p><?= e(hp('hp_blog_subtitle')) ?></p>
            <?php endif; ?>
        </div>
        <div class="blog-grid">
            <?php foreach ($blogPosts as $post): ?>
                <article class="blog-card">
                    <?php if ($post['featured_path']): ?>
                        <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/" class="blog-card-img">
                            <img src="<?= UPLOAD_URL . e($post['featured_path']) ?>"
                                 alt="<?= e($post['title']) ?>">
                        </a>
                    <?php endif; ?>
                    <div class="blog-card-body">
                        <div class="blog-card-meta">
                            <?= formatDate($post['published_at'], 'Y. m. d.') ?>
                        </div>
                        <h3>
                            <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/">
                                <?= e($post['title']) ?>
                            </a>
                        </h3>
                        <?php if ($post['excerpt']): ?>
                            <p><?= e(mb_substr(strip_tags($post['excerpt']), 0, 120)) ?>...</p>
                        <?php endif; ?>
                        <a href="<?= SITE_URL ?>/<?= e($post['slug']) ?>/" class="blog-card-link">
                            Olvasd tovább →
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if (hp('hp_logos_enabled') == '1'):
    $logos = hpJson('hp_logos_items');
    if (!empty($logos)): ?>
<!-- LOGÓK -->
<section class="logos-section">
    <div class="container">
        <?php if (hp('hp_logos_title')): ?>
            <p class="logos-title"><?= e(hp('hp_logos_title')) ?></p>
        <?php endif; ?>
        <div class="logos-grid">
            <?php foreach ($logos as $logo): ?>
                <?php if (!empty($logo['url'])): ?>
                    <a href="<?= e($logo['url']) ?>" target="_blank" rel="noopener" class="logo-item">
                <?php else: ?>
                    <div class="logo-item">
                <?php endif; ?>
                    <?php if (!empty($logo['img'])): ?>
                        <img src="<?= e($logo['img']) ?>" alt="<?= e($logo['name'] ?? '') ?>">
                    <?php else: ?>
                        <span><?= e($logo['name'] ?? '') ?></span>
                    <?php endif; ?>
                <?php echo !empty($logo['url']) ? '</a>' : '</div>'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; endif; ?>

<!-- FOOTER -->
<footer class="site-footer"
        style="background:<?= e($footerBg) ?>;color:<?= e($footerColor) ?>;">
    <div class="container footer-grid">

        <!-- 1. oszlop -->
        <div class="footer-col">
            <?php if (hp('footer_col1_title')): ?>
                <h4 class="footer-col-title"><?= e(hp('footer_col1_title')) ?></h4>
            <?php endif; ?>
            <?php if (hp('footer_col1_content')): ?>
                <div class="footer-col-content"><?= hp('footer_col1_content') ?></div>
            <?php endif; ?>
            <?php if (hp('footer_show_social','1') == '1' && array_filter($socials)): ?>
                <div class="footer-social">
                    <?php
                    $socialIcons = [
                        'facebook'  => 'f',
                        'instagram' => '📸',
                        'linkedin'  => 'in',
                        'youtube'   => '▶',
                        'tiktok'    => '🎵',
                        'twitter'   => 'X',
                    ];
                    foreach ($socials as $platform => $url):
                        if (!$url) continue;
                    ?>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener"
                           class="social-icon" title="<?= e(ucfirst($platform)) ?>">
                            <?= $socialIcons[$platform] ?? ucfirst($platform) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. oszlop -->
        <div class="footer-col">
            <?php if (hp('footer_col2_title')): ?>
                <h4 class="footer-col-title"><?= e(hp('footer_col2_title')) ?></h4>
            <?php endif; ?>
            <?php if (!empty($footerCol2Items)): ?>
                <?= renderMenu($footerCol2Items, 0, 'footer-menu') ?>
            <?php endif; ?>
        </div>

        <!-- 3. oszlop -->
        <div class="footer-col">
            <?php if (hp('footer_col3_title')): ?>
                <h4 class="footer-col-title"><?= e(hp('footer_col3_title')) ?></h4>
            <?php endif; ?>
            <?php if (!empty($footerCol3Items)): ?>
                <?= renderMenu($footerCol3Items, 0, 'footer-menu') ?>
            <?php endif; ?>
        </div>

        <!-- 4. oszlop -->
        <div class="footer-col">
            <?php if (hp('footer_col4_title')): ?>
                <h4 class="footer-col-title"><?= e(hp('footer_col4_title')) ?></h4>
            <?php endif; ?>
            <?php if (hp('footer_col4_content')): ?>
                <div class="footer-col-content"><?= hp('footer_col4_content') ?></div>
            <?php endif; ?>
        </div>

    </div>

    <!-- Copyright sor -->
    <div class="footer-bottom" style="border-top:1px solid rgba(255,255,255,0.1);">
        <div class="container footer-bottom-inner">
            <span><?= e($copyright) ?></span>
            <a href="<?= ADMIN_URL ?>" style="color:<?= e($footerColor) ?>;opacity:0.5;font-size:12px;">
                Admin
            </a>
        </div>
    </div>
</footer>

<script>
// Mobil nav toggle
document.getElementById('navToggle')?.addEventListener('click', function() {
    document.getElementById('siteNav').classList.toggle('open');
});

// GYIK accordion
function toggleFaq(i) {
    const answer = document.getElementById('faq-answer-' + i);
    const item   = document.getElementById('faq-' + i);
    const isOpen = item.classList.contains('open');
    document.querySelectorAll('.faq-item').forEach(el => {
        el.classList.remove('open');
        el.querySelector('.faq-answer').style.maxHeight = null;
    });
    if (!isOpen) {
        item.classList.add('open');
        answer.style.maxHeight = answer.scrollHeight + 'px';
    }
}
</script>
</body>
</html>