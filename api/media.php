<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/uploader.php';

Auth::require();
header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    // Lista lekérés
    case 'list':
        $type   = $_GET['type'] ?? 'any';
        $search = trim($_GET['s'] ?? '');
        $page   = max(1, (int)($_GET['page'] ?? 1));
        $limit  = (int)($_GET['limit'] ?? 40);
        $offset = ($page - 1) * $limit;

        $where  = ['1=1'];
        $params = [];

        if ($type === 'image') {
            $where[]  = "mime_type LIKE 'image/%'";
        } elseif ($type === 'doc') {
            $where[]  = "mime_type NOT LIKE 'image/%'";
        }

        if ($search) {
            $where[]  = "(original_name LIKE ? OR alt LIKE ? OR title LIKE ?)";
            $params[] = '%'.$search.'%';
            $params[] = '%'.$search.'%';
            $params[] = '%'.$search.'%';
        }

        $whereStr = implode(' AND ', $where);
        $total    = db()->queryOne("SELECT COUNT(*) as cnt FROM media WHERE $whereStr", $params)['cnt'];
        $items    = db()->query(
            "SELECT * FROM media WHERE $whereStr ORDER BY created_at DESC LIMIT $limit OFFSET $offset",
            $params
        );

        echo json_encode(['success' => true, 'total' => $total, 'items' => $items]);
        break;

    // Feltöltés
    case 'upload':
        if (empty($_FILES['file'])) {
            echo json_encode(['success' => false, 'message' => 'Nincs fájl.']);
            exit;
        }
        $result = Uploader::upload($_FILES['file']);
        echo json_encode($result);
        break;

    // Alt / cím szerkesztés
    case 'update':
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $id    = (int)($input['id'] ?? 0);
        $alt   = trim($input['alt'] ?? '');
        $title = trim($input['title'] ?? '');
        if (!$id) { echo json_encode(['success'=>false]); exit; }
        db()->execute("UPDATE media SET alt=?, title=? WHERE id=?", [$alt, $title, $id]);
        echo json_encode(['success' => true]);
        break;

    // Törlés
    case 'delete':
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $id    = (int)($input['id'] ?? 0);
        if (!$id) { echo json_encode(['success'=>false]); exit; }
        $ok = Uploader::delete($id);
        echo json_encode(['success' => $ok]);
        break;

    default:
        echo json_encode(['error' => 'Ismeretlen művelet']);
}