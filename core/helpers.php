<?php

// XSS védelem
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// Redirect – headers already sent esetén JS fallback
function redirect($url) {
    if (headers_sent()) {
        // HTML már ment ki – JS redirect
        echo '<script>window.location.replace(' . json_encode($url) . ');</script>';
        echo '<noscript><meta http-equiv="refresh" content="0;url=' . htmlspecialchars($url, ENT_QUOTES) . '"></noscript>';
        exit;
    }
    header('Location: ' . $url);
    exit;
}

// Slug generálás (magyar karakterekkel)
function slugify($text) {
    $hungarian = [
        'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ö'=>'o','ő'=>'o','ú'=>'u','ü'=>'u','ű'=>'u',
        'Á'=>'a','É'=>'e','Í'=>'i','Ó'=>'o','Ö'=>'o','Ő'=>'o','Ú'=>'u','Ü'=>'u','Ű'=>'u'
    ];
    $text = strtr($text, $hungarian);
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

// Egyedi slug generálás (ha már létezik, számot fűz hozzá)
function uniqueSlug($slug, $table, $excludeId = null) {
    $original = $slug;
    $counter  = 1;
    while (true) {
        $sql    = "SELECT id FROM `$table` WHERE slug = ?";
        $params = [$slug];
        if ($excludeId) {
            $sql    .= " AND id != ?";
            $params[] = $excludeId;
        }
        $exists = db()->queryOne($sql, $params);
        if (!$exists) break;
        $slug = $original . '-' . $counter++;
    }
    return $slug;
}

// Fájlméret olvasható formátumban
function formatBytes($bytes) {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)    return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)       return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

// Dátum formázás magyarul
function formatDate($date, $format = 'Y. m. d. H:i') {
    if (!$date) return '-';
    return date($format, strtotime($date));
}

// Beállítás lekérése
function getSetting($key, $default = '') {
    $row = db()->queryOne("SELECT value FROM settings WHERE `key` = ?", [$key]);
    return $row ? $row['value'] : $default;
}

// Beállítás mentése
function setSetting($key, $value) {
    db()->execute(
        "INSERT INTO settings (`key`, `value`) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE `value` = ?",
        [$key, $value, $value]
    );
}

// CSRF token mező HTML-ben
function csrfField() {
    return '<input type="hidden" name="csrf_token" value="' . e(Auth::csrfToken()) . '">';
}

// Flash üzenet beállítása
function setFlash($type, $message) {
    Auth::start();
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Flash üzenet lekérése és törlése
function getFlash() {
    Auth::start();
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// Flash üzenet kiírása HTML-ben
function showFlash() {
    $flash = getFlash();
    if (!$flash) return;
    $type = $flash['type'] === 'success' ? 'success' :
           ($flash['type'] === 'error' ? 'error' : 'info');
    echo '<div class="alert alert-' . $type . '">' . e($flash['message']) . '</div>';
}

/**
 * Quill szerkesztő mező generálása
 */
function quillField(string $name, string $value, string $toolbar): string {
    static $counter = 0;
    $counter++;
    $safeId = 'qeditor_' . $counter . '_' . preg_replace('/[^a-z0-9]/i', '_', $name);

    return '
    <div class="hp-quill-wrap">
        <div class="hp-quill-editor" id="' . $safeId . '"></div>
        <textarea id="textarea_' . $safeId . '" name="' . e($name) . '"
                  style="display:none;">' . e($value) . '</textarea>
    </div>';
}
