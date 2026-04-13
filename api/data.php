<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

define('DATA_DIR', dirname(__DIR__) . '/data');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

function readJson($name) {
    $file = DATA_DIR . "/{$name}.json";
    if (!file_exists($file)) return [];
    return json_decode(file_get_contents($file), true) ?: [];
}

function writeJson($name, $data) {
    file_put_contents(DATA_DIR . "/{$name}.json", json_encode($data, JSON_UNESCAPED_UNICODE));
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    echo json_encode([
        'sku_products' => readJson('products'),
        'sku_batches'  => readJson('batches'),
        'sku_logs'     => readJson('logs')
    ]);

} elseif ($method === 'POST') {
    // Support both JSON body and form-encoded
    $body = file_get_contents('php://input');
    $data = json_decode($body, true);
    if (!$data && isset($_POST['data'])) {
        $data = json_decode(urldecode($_POST['data']), true);
    }
    if ($data) {
        if (isset($data['sku_products'])) writeJson('products', $data['sku_products']);
        if (isset($data['sku_batches']))  writeJson('batches',  $data['sku_batches']);
        if (isset($data['sku_logs']))     writeJson('logs',     $data['sku_logs']);
        echo json_encode(['success' => true]);
    } else {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Invalid data']);
    }
}
