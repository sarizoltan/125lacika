<?php
// hp() és renderMenuPartial() csak egyszer definiálódhat
if (!function_exists('hp')) {
    function hp($key, $default = '') { return getSetting($key, $default); }
}

if (!function_exists('renderMenuPartial')) {
    function renderMenuPartial(array $items, int $parentId = 0, string $class = ''): string {
        $children = array_filter($items, fn($i) => (int)($i['parent_id'] ?? 0) === $parentId);
        if (empty($children)) return '';
        $html = '<ul' . ($class ? ' class="' . $class . '"' : '') . '>';
        foreach ($children as $item) {
            $sub   = renderMenuPartial($items, $item['id'], 'sub-menu');
            $html .= '<li' . ($sub ? ' class="has-children"' : '') . '>';
            $html .= '<a href="' . e($item['url']) . '">' . e($item['title']) . '</a>';
            $html .= $sub . '</li>';
        }
        $html .= '</ul>';
        return $html;
    }
}

$siteName    = hp('site_name', SITE_NAME);
$primaryMenu = db()->queryOne("SELECT id FROM menus WHERE location='primary'");
$menuItems   = $primaryMenu ? db()->query(
    "SELECT * FROM menu_items WHERE menu_id=? ORDER BY `order` ASC",
    [$primaryMenu['id']]
) : [];
?>
<?php if (hp('hp_topbar_enabled','1') == '1'): ?>
<div class="topbar-info">
    <div class="container topbar-inner">
        <div class="topbar-left">
            <?php if (hp('hp_topbar_email')): ?>
                <a href="mailto:<?= e(hp('hp_topbar_email')) ?>">✉️ <?= e(hp('hp_topbar_email')) ?></a>
            <?php endif; ?>
            <?php if (hp('hp_topbar_phone')): ?>
                <a href="tel:<?= e(preg_replace('/\s+/', '', hp('hp_topbar_phone'))) ?>">
                    📞 <?= e(hp('hp_topbar_phone')) ?>
                </a>
            <?php endif; ?>
        </div>
        <div class="topbar-right">
            <?php
            $socials = [
                'facebook' => hp('contact_facebook'),
                'instagram'=> hp('contact_instagram'),
                'linkedin' => hp('contact_linkedin'),
            ];
            if (array_filter($socials)): ?>
                <span><?= e(hp('hp_topbar_social_text','Kövess minket:')) ?></span>
                <?php foreach ($socials as $name => $url): ?>
                    <?php if ($url): ?>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener"
                           class="topbar-social"><?= e(ucfirst($name)) ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= SITE_URL ?>" class="site-logo"><?= e($siteName) ?></a>
        <nav class="site-nav" id="siteNav">
            <?= renderMenuPartial($menuItems, 0, 'nav-menu') ?>
        </nav>
        <button class="nav-toggle" id="navToggle">☰</button>
    </div>
</header>
<script>
document.getElementById('navToggle')?.addEventListener('click', function() {
    document.getElementById('siteNav').classList.toggle('open');
});
</script>
