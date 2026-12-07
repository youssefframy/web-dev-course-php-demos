<?php
header('Content-Type: application/json; charset=UTF-8');

$names = [
    200 => 'OK',
    201 => 'Created',
    400 => 'Bad Request',
    401 => 'Unauthorized',
    403 => 'Forbidden',
    404 => 'Not Found',
    405 => 'Method Not Allowed',
    500 => 'Internal Server Error'
];

$code = (int) ($_GET['code'] ?? 200);

if (!isset($names[$code])) {
    http_response_code(400);
    echo json_encode(['error' => 'Try one of: ' . implode(', ', array_keys($names))], JSON_PRETTY_PRINT);
    exit;
}

http_response_code($code);
echo json_encode(['status' => $code, 'name' => $names[$code]], JSON_PRETTY_PRINT);
