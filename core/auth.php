<?php
require_once __DIR__ . '/db.php';

class Auth {

    // Session indítás
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Bejelentkezés
    public static function login($username, $password) {
        self::start();

        $user = db()->queryOne(
            "SELECT * FROM users WHERE (username = ? OR email = ?) AND status = 1",
            [$username, $username]
        );

        if (!$user) {
            return ['success' => false, 'message' => 'Hibás felhasználónév vagy jelszó.'];
        }

        if (!password_verify($password, $user['password'])) {
            return ['success' => false, 'message' => 'Hibás felhasználónév vagy jelszó.'];
        }

        // Session feltöltése
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['logged_in'] = true;

        // Session rögzítés (session fixation ellen)
        session_regenerate_id(true);

        return ['success' => true];
    }

    // Kijelentkezés
    public static function logout() {
        self::start();
        $_SESSION = [];
        session_destroy();
        header('Location: ' . ADMIN_URL . '/login.php');
        exit;
    }

    // Be van-e jelentkezve?
    public static function check() {
        self::start();
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }

    // Ha nincs bejelentkezve, átirányít
    public static function require() {
        if (!self::check()) {
            header('Location: ' . ADMIN_URL . '/login.php');
            exit;
        }
    }

    // Aktuális felhasználó
    public static function user() {
        self::start();
        if (!self::check()) return null;

        return db()->queryOne(
            "SELECT id, username, email, role, first_name, last_name, avatar FROM users WHERE id = ?",
            [$_SESSION['user_id']]
        );
    }

    // Jogosultság ellenőrzés
    public static function hasRole($role) {
        self::start();
        $roles = ['author' => 1, 'editor' => 2, 'admin' => 3];
        $userRole = $_SESSION['role'] ?? 'author';
        return ($roles[$userRole] ?? 0) >= ($roles[$role] ?? 99);
    }

    // Csak admin mehet tovább
    public static function requireAdmin() {
        self::require();
        if (!self::hasRole('admin')) {
            http_response_code(403);
            die('Nincs jogosultságod ehhez a művelethez.');
        }
    }

    // CSRF token generálás
    public static function csrfToken() {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // CSRF token ellenőrzés
    public static function verifyCsrf($token) {
        self::start();
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            die('Érvénytelen CSRF token.');
        }
        return true;
    }
}