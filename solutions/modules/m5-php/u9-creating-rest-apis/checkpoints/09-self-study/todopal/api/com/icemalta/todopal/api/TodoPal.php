<?php
require 'com/icemalta/todopal/model/User.php';
require 'com/icemalta/todopal/model/AccessToken.php';
require 'com/icemalta/todopal/model/Todo.php';
require 'com/icemalta/todopal/util/ApiUtil.php';
use com\icemalta\todopal\model\{User, AccessToken, Todo};
use com\icemalta\todopal\util\ApiUtil;

/**
 * Endpoints
 *
 * GET
 *  /todopal/api/todo - Get all todos for the user
 *  /todopal/api/todo/:id - Get a specific todo
 *  /todopal/api/token - Check if a token is valid
 *
 * POST
 *  /todopal/api/login - Login (returns a token)
 *  /todopal/api/logout - Logout
 *  /todopal/api/user - Register a user
 *  /todopal/api/todo - Add a todo
 *
 * PATCH
 *  /todopal/api/user - Modify the user's account
 *  /todopal/api/todo - Modify a todo
 *
 * DELETE
 *  /todopal/api/user/:id - Delete the user's account
 *  /todopal/api/todo/:id - Delete a todo
 */

cors();

$endpoints = [];
$requestData = [];
header('Content-Type: application/json; charset=UTF-8');

/* BASE URI */
$BASE_URI = '/todopal/api/';

/* Response Function */
function sendResponse(mixed $data = null, int $code = 200, mixed $error = null): void
{
    $response = [];
    if (!is_null($data)) {
        $response['data'] = $data;
    }
    if (!is_null($error)) {
        $response['error'] = $error;
    }
    // The status must be set before anything is echoed, because echoing sends the headers.
    http_response_code($code);
    echo json_encode((object) $response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/* CORS */
function cors(): void
{
    // Only pages served from these origins may call the API from a browser.
    $allowedOrigins = ['http://localhost:8001', 'http://127.0.0.1:8001'];
    $origin = $_SERVER['HTTP_ORIGIN'] ?? null;
    if ($origin !== null && in_array($origin, $allowedOrigins, true)) {
        header("Access-Control-Allow-Origin: $origin");
        header('Vary: Origin');
        header('Access-Control-Max-Age: 86400'); // cache for 1 day
    }

    // A pre-flight request: the browser asks what is allowed before it sends the real request.
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
            header('Access-Control-Allow-Methods: GET, POST, OPTIONS, PATCH, DELETE');
        }
        if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'])) {
            header('Access-Control-Allow-Headers: X-Api-Key, X-Api-User');
        }
        http_response_code(204);
        exit(0);
    }
}

/* Get Request Data */
$requestMethod = $_SERVER['REQUEST_METHOD'];
switch ($requestMethod) {
    case 'GET':
        $requestData = $_GET;
        break;
    case 'POST':
        $requestData = $_POST;
        break;
    case 'PATCH':
        // PHP only fills $_POST for POST requests, so a PATCH body is read and split by hand.
        if (str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data')) {
            ApiUtil::parse_raw_http_request($requestData);
        } else {
            parse_str(file_get_contents('php://input'), $requestData);
        }
        break;
    case 'DELETE':
        break;
    default:
        sendResponse(null, 405, 'Method not allowed.');
        exit;
}

/* Extract EndPoint */
$uriPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$relativePath = trim(substr($uriPath, strlen(rtrim($BASE_URI, '/'))), '/');
$path = explode('/', $relativePath);
$endPoint = $relativePath === '' ? '/' : $path[0];
$requestData['dataId'] = $path[1] ?? null;

/* Extract Token */
// The user and token only ever come from the headers, never from the body or query string.
unset($requestData['user'], $requestData['token']);
if (isset($_SERVER['HTTP_X_API_USER'])) {
    $requestData['user'] = (int) $_SERVER['HTTP_X_API_USER'];
}
if (isset($_SERVER['HTTP_X_API_KEY'])) {
    $requestData['token'] = $_SERVER['HTTP_X_API_KEY'];
}

/* Helper Functions */
// Reads a request field as a string. A missing field, or one sent as an array, gives ''.
function input(array $requestData, string $key): string
{
    $value = $requestData[$key] ?? '';
    return is_string($value) ? $value : '';
}

// Turns an id from the URL or the body into a positive integer, or null if it is not one.
function parseId(mixed $value): ?int
{
    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false ? null : $id;
}

/* Token Function */
function checkToken(array $requestData): bool
{
    if (!isset($requestData['token']) || !isset($requestData['user'])) {
        return false;
    }
    $token = new AccessToken($requestData['user'], $requestData['token']);
    return AccessToken::verify($token);
}

/* EndPoint Handlers */
$endpoints['/'] = function (string $requestMethod, array $requestData): void {
    sendResponse('Welcome to TodoPal API!');
};

$endpoints['404'] = function (string $requestMethod, array $requestData): void {
    sendResponse(null, 404, 'Endpoint ' . ($requestData['endPoint'] ?? '') . ' not found.');
};

$endpoints['user'] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        $email = trim(input($requestData, 'email'));
        $password = input($requestData, 'password');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            sendResponse(null, 400, 'A valid email address and a password of at least 8 characters are required.');
            return;
        }
        try {
            $user = User::save(new User($email, $password));
        } catch (PDOException $e) {
            // 23000 is an integrity constraint violation: here, the UNIQUE index on email.
            if ($e->getCode() === '23000') {
                sendResponse(null, 409, 'An account with that email address already exists.');
                return;
            }
            throw $e;
        }
        sendResponse($user, 201);
    } elseif ($requestMethod === 'PATCH') {
        if (!checkToken($requestData)) {
            sendResponse(null, 403, 'Missing, invalid or expired token.');
            return;
        }
        // Only the account the token belongs to can be changed.
        $user = User::getById($requestData['user']);
        if ($user === null) {
            sendResponse(null, 404, 'User not found.');
            return;
        }
        // Changing the email or password needs the current password as well.
        if (User::authenticate(new User($user->getEmail(), input($requestData, 'currentPassword'))) === null) {
            sendResponse(null, 403, 'The current password is not correct.');
            return;
        }
        $email = trim(input($requestData, 'email'));
        $password = input($requestData, 'password');
        if ($email === '' && $password === '') {
            sendResponse(null, 400, 'Send a new email address, a new password, or both.');
            return;
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            sendResponse(null, 400, 'That is not a valid email address.');
            return;
        }
        if ($password !== '' && strlen($password) < 8) {
            sendResponse(null, 400, 'A password needs at least 8 characters.');
            return;
        }
        if ($email !== '') {
            $user->setEmail($email);
        }
        $user->setPassword($password); // empty means: keep the current password
        try {
            $user = User::save($user);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                sendResponse(null, 409, 'An account with that email address already exists.');
                return;
            }
            throw $e;
        }
        sendResponse($user);
    } elseif ($requestMethod === 'DELETE') {
        if (!checkToken($requestData)) {
            sendResponse(null, 403, 'Missing, invalid or expired token.');
            return;
        }
        $id = parseId($requestData['dataId']);
        if ($id === null) {
            sendResponse(null, 400, 'A user id is required, such as /user/3.');
            return;
        }
        if ($id !== $requestData['user']) {
            sendResponse(null, 403, 'You can only delete your own account.');
            return;
        }
        // The foreign keys delete the user's tokens and todos with the user.
        User::delete(new User('', '', 'user', $id));
        sendResponse('Your account has been deleted.');
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

$endpoints['login'] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        $email = trim(input($requestData, 'email'));
        $password = input($requestData, 'password');
        $user = User::authenticate(new User($email, $password));
        if ($user) {
            $token = new AccessToken($user->getId());
            $token = AccessToken::save($token);
            sendResponse(['user' => $user->getId(), 'token' => $token->getToken()]);
        } else {
            sendResponse(null, 401, 'Login failed.');
        }
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

$endpoints['logout'] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        if (checkToken($requestData)) {
            // Logging out deletes all of the user's tokens.
            AccessToken::delete(new AccessToken($requestData['user']));
            sendResponse('You have been logged out.');
        } else {
            sendResponse(null, 403, 'Missing, invalid or expired token.');
        }
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

$endpoints['token'] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'GET') {
        sendResponse(['valid' => checkToken($requestData), 'token' => $requestData['token'] ?? null]);
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

$endpoints['todo'] = function (string $requestMethod, array $requestData): void {
    // Every todo route needs a valid token.
    if (!checkToken($requestData)) {
        sendResponse(null, 403, 'Missing, invalid or expired token.');
        return;
    }
    $userId = $requestData['user'];

    if ($requestMethod === 'GET') {
        if ($requestData['dataId'] !== null) {
            $todoId = parseId($requestData['dataId']);
            if ($todoId === null) {
                sendResponse(null, 400, 'A todo id is required, such as /todo/3.');
                return;
            }
            $todo = Todo::getById($todoId, $userId);
            if ($todo === null) {
                sendResponse(null, 404, 'Todo not found.');
            } else {
                sendResponse($todo);
            }
        } else {
            $todos = Todo::load(new Todo($userId));
            sendResponse($todos);
        }
    } elseif ($requestMethod === 'POST') {
        $title = trim(input($requestData, 'title'));
        if ($title === '' || strlen($title) > 255) {
            sendResponse(null, 400, 'A title of 1 to 255 characters is required.');
            return;
        }
        $todo = Todo::save(new Todo($userId, $title, input($requestData, 'notes')));
        sendResponse($todo, 201);
    } elseif ($requestMethod === 'PATCH') {
        $id = parseId($requestData['id'] ?? null);
        $title = trim(input($requestData, 'title'));
        if ($id === null || $title === '' || strlen($title) > 255) {
            sendResponse(null, 400, 'A todo id and a title of 1 to 255 characters are required.');
            return;
        }
        $complete = filter_var($requestData['complete'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $todo = Todo::save(new Todo($userId, $title, input($requestData, 'notes'), 0, $complete, $id));
        if ($todo === null) {
            sendResponse(null, 404, 'Todo not found.');
        } else {
            sendResponse($todo);
        }
    } elseif ($requestMethod === 'DELETE') {
        $todoId = parseId($requestData['dataId']);
        if ($todoId === null) {
            sendResponse(null, 400, 'A todo id is required, such as /todo/3.');
            return;
        }
        if (Todo::delete(new Todo(todoUserId: $userId, todoId: $todoId))) {
            sendResponse(true);
        } else {
            sendResponse(null, 404, 'Todo not found.');
        }
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

/* Call The EndPoint */
try {
    if (isset($endpoints[$endPoint])) {
        $endpoints[$endPoint]($requestMethod, $requestData);
    } else {
        $endpoints['404']($requestMethod, ['endPoint' => $endPoint]);
    }
} catch (Throwable $e) {
    // The details go to the server's log (the terminal running php -S), not to the client.
    error_log((string) $e);
    sendResponse(null, 500, 'Internal server error.');
}
