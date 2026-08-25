<?php
function hp_f($key, $d = '') { return getSetting($key, $d); }
$footerBg    = hp_f('footer_bg_color','#0f172a');
$footerColor = hp_f('footer_text_color','#94a3b8');
$copyright   = str_replace('{year}', date('Y'),
    hp_f('footer_copyright', '© ' . date('Y') . ' ' . getSetting('site_name', SITE_NAME))
);

$f2id    = (int)hp_f('footer_col2_menu');
$f3id    = (int)hp_f('footer_col3_menu');
$f2items = $f2id ? db()->query("SELECT * FROM menu_items WHERE menu_id=? ORDER BY `order`",[$f2id]) : [];
$f3items = $f3id ? db()->query("SELECT * FROM menu_items WHERE menu_id=? ORDER BY `order`",[$f3id]) : [];

function renderFooterMenu(array $items): string {
    $top = array_filter($items, fn($i) => empty($i['parent_id']));
    if (empty($top)) return '';
    $html = '<ul class="footer-menu">';
    foreach ($top as $item) {
        $html .= '<li><a href="' . e($item['url']) . '">' . e($item['title']) . '</a></li>';
    }
    $html .= '</ul>';
    return $html;
}

$socials = [
    'facebook' => hp_f('contact_facebook'),
    'instagram'=> hp_f('contact_instagram'),
    'linkedin' => hp_f('contact_linkedin'),
    'youtube'  => hp_f('contact_youtube'),
    'tiktok'   => hp_f('contact_tiktok'),
    'twitter'  => hp_f('contact_twitter'),
];
?>
<footer class="site-footer"
        style="background:<?= e($footerBg) ?>;color:<?= e($footerColor) ?>;">
    <div class="container footer-grid">
        <div class="footer-col">
            <?php if (hp_f('footer_col1_title')): ?>
                <h4 class="footer-col-title"><?= e(hp_f('footer_col1_title')) ?></h4>
            <?php endif; ?>
            <?php if (hp_f('footer_col1_content')): ?>
                <div class="footer-col-content"><?= hp_f('footer_col1_content') ?></div>
            <?php endif; ?>
            <?php if (hp_f('footer_show_social','1') == '1' && array_filter($socials)): ?>
                <div class="footer-social">
                    <?php foreach ($socials as $name => $url): if (!$url) continue; ?>
                        <a href="<?= e($url) ?>" target="_blank" rel="noopener"
                           class="social-icon" title="<?= e(ucfirst($name)) ?>">
                            <?= strtoupper(substr($name,0,2)) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="footer-col">
            <?php if (hp_f('footer_col2_title')): ?>
                <h4 class="footer-col-title"><?= e(hp_f('footer_col2_title')) ?></h4>
            <?php endif; ?>
            <?= renderFooterMenu($f2items) ?>
        </div>
        <div class="footer-col">
            <?php if (hp_f('footer_col3_title')): ?>
                <h4 class="footer-col-title"><?= e(hp_f('footer_col3_title')) ?></h4>
            <?php endif; ?>
            <?= renderFooterMenu($f3items) ?>
        </div>
        <div class="footer-col">
            <?php if (hp_f('footer_col4_title')): ?>
                <h4 class="footer-col-title"><?= e(hp_f('footer_col4_title')) ?></h4>
            <?php endif; ?>
            <?php if (hp_f('footer_col4_content')): ?>
                <div class="footer-col-content"><?= hp_f('footer_col4_content') ?></div>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom" style="border-top:1px solid rgba(255,255,255,0.1);">
        <div class="container footer-bottom-inner">
            <span><?= e($copyright) ?></span>
            <a href="<?= ADMIN_URL ?>"
               style="color:<?= e($footerColor) ?>;opacity:0.4;font-size:12px;">Admin</a>
        </div>
    </div>
</footer>