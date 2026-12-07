<?php
function cors()
{
    // Allow from any origin (fine for testing, too open for a real API)
    if (isset($_SERVER['HTTP_ORIGIN'])) {
        header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
        header('Access-Control-Max-Age: 86400'); // cache for 1 day
    }

    // A pre-flight request: the browser asks what is allowed before it sends the real request
    if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, DELETE');
        }
        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'])) {
            header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");
        }
        exit(0);
    }
}

// cors();

header('Content-Type: application/json; charset=UTF-8');
echo json_encode([
    'message' => 'Hello from the API on port 8000.',
    'method' => $_SERVER['REQUEST_METHOD']
]);
