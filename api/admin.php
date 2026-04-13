<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

define('DATA_DIR', dirname(__DIR__) . '/data');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Forbidden']);
    exit;
}

function getUsers() {
    $file = DATA_DIR . '/users.json';
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true) ?: [];
}

function saveUsers($users) {
    file_put_contents(DATA_DIR . '/users.json', json_encode(array_values($users), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

function readJson($name) {
    $file = DATA_DIR . "/{$name}.json";
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true) ?: [];
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'get_users':
        $users = getUsers();
        $safe = array_map(function($u) {
            unset($u['password']);
            return $u;
        }, $users);
        echo json_encode(array_values($safe));
        break;

    case 'approve_user':
        $id = $_POST['id'] ?? '';
        $users = getUsers();
        foreach ($users as &$u) {
            if ($u['id'] === $id) { $u['status'] = 'approved'; break; }
        }
        saveUsers($users);
        echo json_encode(['success' => true]);
        break;

    case 'reject_user':
        $id = $_POST['id'] ?? '';
        $users = getUsers();
        foreach ($users as &$u) {
            if ($u['id'] === $id) { $u['status'] = 'rejected'; break; }
        }
        saveUsers($users);
        echo json_encode(['success' => true]);
        break;

    case 'delete_user':
        $id = $_POST['id'] ?? '';
        if ($id === '1') {
            echo json_encode(['success' => false, 'message' => 'ไม่สามารถลบบัญชี Admin หลักได้']);
            break;
        }
        $users = getUsers();
        $users = array_filter($users, fn($u) => $u['id'] !== $id);
        saveUsers($users);
        echo json_encode(['success' => true]);
        break;

    case 'reset_password':
        $id       = $_POST['id'] ?? '';
        $newPass  = $_POST['new_password'] ?? '';
        if (strlen($newPass) < 6) {
            echo json_encode(['success' => false, 'message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);
            break;
        }
        $users = getUsers();
        foreach ($users as &$u) {
            if ($u['id'] === $id) { $u['password'] = password_hash($newPass, PASSWORD_DEFAULT); break; }
        }
        saveUsers($users);
        echo json_encode(['success' => true]);
        break;

    case 'get_data':
        echo json_encode([
            'products' => readJson('products'),
            'batches'  => readJson('batches'),
            'logs'     => readJson('logs')
        ]);
        break;

    case 'clear_logs':
        file_put_contents(DATA_DIR . '/logs.json', '[]');
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
}
