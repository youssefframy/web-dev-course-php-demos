<?php
// The API. It reads the request, calls the model, and answers with JSON: {"data": ...} or {"error": "..."}.
require_once 'model/Note.php';

header('Content-Type: application/json');

function sendResponse(mixed $data = null, int $code = 200, ?string $error = null): void
{
    http_response_code($code);
    echo json_encode($error ? ['error' => $error] : ['data' => $data]);
}

try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            sendResponse(Note::load());
            break;
        case 'POST':
            $text = $_POST['text'] ?? '';
            if ($text === '') {
                sendResponse(null, 400, 'Please send some text.');
                break;
            }
            sendResponse(Note::save(new Note($text)), 201);
            break;
        case 'DELETE':
            $id = (int) ($_GET['id'] ?? 0);
            sendResponse(Note::delete(new Note(id: $id)));
            break;
        default:
            sendResponse(null, 405, 'Method not allowed.');
    }
} catch (Exception $e) {
    sendResponse(null, 500, $e->getMessage());
}
