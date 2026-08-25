<?php
require_once __DIR__ . '/core/config.php';
require_once __DIR__ . '/core/db.php';
require_once __DIR__ . '/core/auth.php';
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/router.php';

// ── Frontend útvonalak ────────────────────────────────────

// Főoldal
Router::get('/', function() {
    require __DIR__ . '/public/index.php';
});

// Blog lista
Router::get('/blog', function() {
    require __DIR__ . '/public/blog.php';
});

// Blog lapozó
Router::get('/blog/oldal/:id', function($params) {
    $_GET['paged'] = $params['id'];
    require __DIR__ . '/public/blog.php';
});

// Kategória archívum
Router::get('/kategoria/:slug', function($params) {
    $_GET['category'] = $params['slug'];
    require __DIR__ . '/public/blog.php';
});

// Kategória lapozó
Router::get('/kategoria/:slug/oldal/:id', function($params) {
    $_GET['category'] = $params['slug'];
    $_GET['paged']    = $params['id'];
    require __DIR__ . '/public/blog.php';
});

// Címke archívum
Router::get('/cimke/:slug', function($params) {
    $_GET['tag'] = $params['slug'];
    require __DIR__ . '/public/blog.php';
});

// Szerző archívum
Router::get('/szerzo/:slug', function($params) {
    $_GET['author'] = $params['slug'];
    require __DIR__ . '/public/blog.php';
});

// ── Dinamikus útvonalak (GET + POST) ─────────────────────
// POST is kell: hozzászólás küldése a bejegyzés oldalán
$dynamicHandler = function($params) {
    $segments = explode('/', trim($params['any'], '/'));

    // Dátum archívum – /2026/08/
    if (count($segments) === 2 && is_numeric($segments[0]) && is_numeric($segments[1])) {
        $_GET['year']  = $segments[0];
        $_GET['month'] = $segments[1];
        require __DIR__ . '/public/blog.php';
        return;
    }

    // Egyetlen szegmens: bejegyzés VAGY oldal
    if (count($segments) === 1) {
        $slug = $segments[0];

        // Először bejegyzésként keressük
        $post = db()->queryOne(
            "SELECT id FROM posts WHERE slug=? AND type='post' AND status='published'",
            [$slug]
        );
        if ($post) {
            $_GET['slug'] = $slug;
            require __DIR__ . '/public/post.php';
            return;
        }

        // Oldalként keressük
        $page = db()->queryOne(
            "SELECT id FROM posts WHERE slug=? AND type='page' AND status='published'",
            [$slug]
        );
        if ($page) {
            $_GET['page_slug'] = $slug;
            require __DIR__ . '/public/page.php';
            return;
        }

        Router::notFound();
        return;
    }

    // Több szegmens: oldal hierarchia
    $slug = end($segments);
    $page = db()->queryOne(
        "SELECT id FROM posts WHERE slug=? AND type='page' AND status='published'",
        [$slug]
    );
    if ($page) {
        $_GET['page_slug'] = implode('/', $segments);
        require __DIR__ . '/public/page.php';
        return;
    }

    Router::notFound();
};

Router::add('GET',  '/:any', $dynamicHandler);
Router::add('POST', '/:any', $dynamicHandler);

Router::dispatch();