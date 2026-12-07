<?php
header('Content-Type: application/json; charset=UTF-8');

// PHP stores the request header X-Api-User as $_SERVER['HTTP_X_API_USER'], and X-Api-Key as HTTP_X_API_KEY.
$user = $_SERVER['HTTP_X_API_USER'] ?? null;
$key = $_SERVER['HTTP_X_API_KEY'] ?? null;

// A pretend login: this user and this token are the only ones the demo accepts.
if ($user === '1' && $key === 'secret-token') {
    http_response_code(200);
    echo json_encode(['data' => 'Welcome back, user 1.'], JSON_PRETTY_PRINT);
} else {
    http_response_code(403);
    echo json_encode(['error' => 'Missing, invalid or expired token.'], JSON_PRETTY_PRINT);
}
