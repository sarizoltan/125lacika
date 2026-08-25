<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

switch ($action) {

    case 'list':
        $role   = $_GET['role'] ?? '';
        $search = trim($_GET['s'] ?? '');
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = (int)($_GET['limit'] ?? 20);
        $offset = ($page - 1) * $limit;

        $where  = ['status = 1'];
        $params = [];

        if ($role) {
            $where[]  = 'role = ?';
            $params[] = $role;
        }
        if ($search) {
            $where[]  = '(username LIKE ? OR email LIKE ? OR first_name LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }

        $whereStr = implode(' AND ', $where);
        $total    = db()->queryOne(
            "SELECT COUNT(*) as cnt FROM users WHERE $whereStr", $params
        )['cnt'];

        $users = db()->query(
            "SELECT id, username, email, role, first_name, last_name, avatar, status, created_at
             FROM users WHERE $whereStr ORDER BY username ASC LIMIT $limit OFFSET $offset",
            $params
        );

        echo json_encode([
            'success' => true,
            'total'   => $total,
            'users'   => $users,
        ]);
        break;

    case 'get':
        $id   = (int)($_GET['id'] ?? 0);
        $user = $id ? db()->queryOne(
            "SELECT id, username, email, role, first_name, last_name, avatar, bio, status, created_at
             FROM users WHERE id=?", [$id]
        ) : null;

        if ($user) {
            echo json_encode(['success' => true, 'user' => $user]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Felhasználó nem található.']);
        }
        break;

    case 'me':
        $user = Auth::user();
        echo json_encode([
            'success' => true,
            'user'    => [
                'id'         => $user['id'],
                'username'   => $user['username'],
                'email'      => $user['email'],
                'role'       => $user['role'],
                'first_name' => $user['first_name'],
                'last_name'  => $user['last_name'],
                'avatar'     => $user['avatar'],
            ],
        ]);
        break;

    case 'check_username':
        $username  = trim($_GET['username'] ?? '');
        $excludeId = (int)($_GET['exclude_id'] ?? 0);
        $exists    = db()->queryOne(
            "SELECT id FROM users WHERE username=? AND id != ?",
            [$username, $excludeId]
        );
        echo json_encode(['available' => !$exists]);
        break;

    case 'check_email':
        $email     = trim($_GET['email'] ?? '');
        $excludeId = (int)($_GET['exclude_id'] ?? 0);
        $exists    = db()->queryOne(
            "SELECT id FROM users WHERE email=? AND id != ?",
            [$email, $excludeId]
        );
        echo json_encode(['available' => !$exists]);
        break;

    default:
        echo json_encode(['error' => 'Ismeretlen művelet.']);
}