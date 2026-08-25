<?php
require_once __DIR__ . '/../core/config.php';
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/helpers.php';

Auth::require();
header('Content-Type: application/json');

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $_GET['action'] ?? $input['action'] ?? '';

switch ($action) {

    case 'add_category':
        $name = trim($input['name'] ?? '');
        if (!$name) { echo json_encode(['success'=>false]); exit; }
        $slug = uniqueSlug(slugify($name), 'categories');
        db()->execute("INSERT INTO categories (name, slug) VALUES (?,?)", [$name, $slug]);
        echo json_encode(['success'=>true, 'id'=>db()->lastInsertId(), 'name'=>$name]);
        break;

    default:
        echo json_encode(['error'=>'Ismeretlen művelet']);
}