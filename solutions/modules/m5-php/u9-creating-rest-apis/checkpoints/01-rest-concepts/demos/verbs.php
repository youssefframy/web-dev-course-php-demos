<?php
header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $code = 200;
        $message = 'Here is the todo.';
        break;
    case 'POST':
        $code = 201;
        $message = 'Todo created.';
        break;
    case 'PATCH':
        $code = 200;
        $message = 'Todo changed.';
        break;
    case 'DELETE':
        $code = 200;
        $message = 'Todo deleted.';
        break;
    default:
        $code = 405;
        $message = 'Method not allowed.';
}

http_response_code($code);
echo json_encode(['method' => $method, 'message' => $message], JSON_PRETTY_PRINT);
