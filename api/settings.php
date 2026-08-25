<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();
header('Content-Type: application/json');

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {

    case 'get':
        $key   = $_GET['key'] ?? '';
        $value = $key ? getSetting($key) : null;
        echo json_encode(['success' => true, 'value' => $value]);
        break;

    case 'get_multiple':
        $keys   = $_GET['keys'] ?? [];
        $result = [];
        foreach ((array)$keys as $key) {
            $result[$key] = getSetting($key);
        }
        echo json_encode(['success' => true, 'settings' => $result]);
        break;

    case 'set':
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
        $key   = $input['key']   ?? '';
        $value = $input['value'] ?? '';
        if ($key) {
            setSetting($key, $value);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Hiányzó kulcs.']);
        }
        break;

    case 'set_multiple':
        $input    = json_decode(file_get_contents('php://input'), true) ?? [];
        $settings = $input['settings'] ?? [];
        foreach ($settings as $key => $value) {
            setSetting($key, $value);
        }
        echo json_encode(['success' => true, 'count' => count($settings)]);
        break;

    case 'all':
        $rows   = db()->query("SELECT `key`, `value` FROM settings ORDER BY `key`");
        $result = [];
        foreach ($rows as $row) {
            $result[$row['key']] = $row['value'];
        }
        echo json_encode(['success' => true, 'settings' => $result]);
        break;

    default:
        echo json_encode(['error' => 'Ismeretlen művelet.']);
}