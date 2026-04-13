<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

define('DATA_DIR', dirname(__DIR__) . '/data');

function getUsers() {
    $file = DATA_DIR . '/users.json';
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true) ?: [];
}

function saveUsers($users) {
    file_put_contents(DATA_DIR . '/users.json', json_encode(array_values($users), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
}

// Auto-create default admin if no users exist
$users = getUsers();
if (empty($users)) {
    $users = [[
        'id'         => '1',
        'username'   => 'admin',
        'password'   => password_hash('admin123', PASSWORD_DEFAULT),
        'name'       => 'ผู้ดูแลระบบ',
        'role'       => 'admin',
        'status'     => 'approved',
        'created_at' => date('Y-m-d')
    ]];
    saveUsers($users);
}

$action = $_POST['action'] ?? $_GET['action'] ?? '';

switch ($action) {

    case 'login':
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $user = null;
        foreach ($users as $u) {
            if ($u['username'] === $username) { $user = $u; break; }
        }
        if (!$user || !password_verify($password, $user['password'])) {
            echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง']);
            break;
        }
        if ($user['status'] === 'pending') {
            echo json_encode(['success' => false, 'message' => 'บัญชีของคุณรอการอนุมัติจากผู้ดูแลระบบ', 'status' => 'pending']);
            break;
        }
        if ($user['status'] === 'rejected') {
            echo json_encode(['success' => false, 'message' => 'บัญชีของคุณถูกปฏิเสธ กรุณาติดต่อผู้ดูแลระบบ']);
            break;
        }
        $_SESSION['user_id']  = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['name']     = $user['name'];
        $_SESSION['role']     = $user['role'];
        echo json_encode(['success' => true, 'role' => $user['role'], 'name' => $user['name']]);
        break;

    case 'register':
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $name     = trim($_POST['name'] ?? '');
        if (!$username || !$password || !$name) {
            echo json_encode(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบทุกช่อง']);
            break;
        }
        if (strlen($username) < 3) {
            echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้ต้องมีอย่างน้อย 3 ตัวอักษร']);
            break;
        }
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);
            break;
        }
        foreach ($users as $u) {
            if ($u['username'] === $username) {
                echo json_encode(['success' => false, 'message' => 'ชื่อผู้ใช้นี้มีอยู่แล้ว']);
                exit;
            }
        }
        $newUser = [
            'id'         => (string) time() . rand(100, 999),
            'username'   => $username,
            'password'   => password_hash($password, PASSWORD_DEFAULT),
            'name'       => $name,
            'role'       => 'user',
            'status'     => 'pending',
            'created_at' => date('Y-m-d')
        ];
        $users[] = $newUser;
        saveUsers($users);
        echo json_encode(['success' => true, 'message' => 'สมัครสมาชิกเรียบร้อย! รอการอนุมัติจากผู้ดูแลระบบ']);
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    case 'check':
        if (isset($_SESSION['user_id'])) {
            echo json_encode(['logged_in' => true, 'name' => $_SESSION['name'], 'role' => $_SESSION['role'], 'username' => $_SESSION['username']]);
        } else {
            echo json_encode(['logged_in' => false]);
        }
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
