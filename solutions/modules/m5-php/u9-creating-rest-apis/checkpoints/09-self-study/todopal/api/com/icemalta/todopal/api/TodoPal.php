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
    // The status must be set before anything is echoed.
    http_response_code($code);
    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}

/* CORS */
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
        parse_str(file_get_contents('php://input'), $requestData);
        ApiUtil::parse_raw_http_request($requestData);
        $requestData = is_array($requestData) ? $requestData : [];
        break;
    case 'DELETE':
        break;
    default:
        sendResponse(null, 405, 'Method not allowed.');
        exit;
}

/* Extract EndPoint */
$parsedURI = parse_url($_SERVER['REQUEST_URI']);
$path = explode('/', str_replace($BASE_URI, '', $parsedURI['path']));
$endPoint = $path[0];
$requestData['dataId'] = isset($path[1]) ? $path[1] : null;
if (empty($endPoint)) {
    $endPoint = '/';
}

/* Extract Token */
if (isset($_SERVER['HTTP_X_API_USER'])) {
    $requestData['user'] = $_SERVER['HTTP_X_API_USER'];
}
if (isset($_SERVER['HTTP_X_API_KEY'])) {
    $requestData['token'] = $_SERVER['HTTP_X_API_KEY'];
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
        $email = $requestData['email'] ?? '';
        $password = $requestData['password'] ?? '';
        if ($email === '' || $password === '') {
            sendResponse(null, 400, 'An email and a password are required.');
            return;
        }
        $user = new User($email, $password);
        $user = User::save($user);
        sendResponse($user, 201);
    } else if ($requestMethod === 'PATCH') {
        if (checkToken($requestData)) {
            // Only the user the token belongs to can be changed.
            $email = $requestData['email'] ?? '';
            $password = $requestData['password'] ?? '';
            if ($email === '' || $password === '') {
                sendResponse(null, 400, 'An email and a password are required.');
                return;
            }
            $user = new User($email, $password, 'user', $requestData['user']);
            $user = User::save($user);
            sendResponse($user);
        } else {
            sendResponse(null, 403, 'Missing, invalid or expired token.');
        }
    } else if ($requestMethod === 'DELETE') {
        if (checkToken($requestData)) {
            // A user can only delete their own account.
            if ((int) $requestData['dataId'] !== (int) $requestData['user']) {
                sendResponse(null, 403, 'You can only delete your own account.');
                return;
            }
            $user = new User('', '', 'user', (int) $requestData['dataId']);
            User::delete($user);
            sendResponse('Your account has been deleted.');
        } else {
            sendResponse(null, 403, 'Missing, invalid or expired token.');
        }
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

$endpoints['login'] = function (string $requestMethod, array $requestData): void {
    if ($requestMethod === 'POST') {
        $email = $requestData['email'] ?? '';
        $password = $requestData['password'] ?? '';
        $user = new User($email, $password);
        $user = User::authenticate($user);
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
            $userId = $requestData['user'];
            $token = new AccessToken($userId);
            AccessToken::delete($token);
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
        if (checkToken($requestData)) {
            sendResponse(['valid' => true, 'token' => $requestData['token']]);
        } else {
            sendResponse(['valid' => false, 'token' => $requestData['token'] ?? null]);
        }
    } else {
        sendResponse(null, 405, 'Method not allowed.');
    }
};

$endpoints['todo'] = function (string $requestMethod, array $requestData): void {
    if (checkToken($requestData)) {
        if ($requestMethod === 'GET') {
            $userId = $requestData['user'];
            if ($requestData['dataId']) {
                $todo = Todo::getById((int) $requestData['dataId'], $userId);
                if ($todo) {
                    sendResponse($todo);
                } else {
                    sendResponse(null, 404, 'Todo not found.');
                }
            } else {
                $todo = new Todo($userId);
                $todos = Todo::load($todo);
                sendResponse($todos);
            }
        } elseif ($requestMethod === 'POST') {
            $userId = $requestData['user'];
            $title = $requestData['title'] ?? '';
            $notes = $requestData['notes'] ?? '';
            if ($title === '') {
                sendResponse(null, 400, 'A title is required.');
                return;
            }
            $todo = new Todo($userId, $title, $notes);
            $todo = Todo::save($todo);
            sendResponse($todo, 201);
        } else if ($requestMethod === 'PATCH') {
            $userId = $requestData['user'];
            $title = $requestData['title'] ?? '';
            $notes = $requestData['notes'] ?? '';
            $id = $requestData['id'] ?? 0;
            if ($title === '' || !$id) {
                sendResponse(null, 400, 'A todo id and a title are required.');
                return;
            }
            $complete = filter_var($requestData['complete'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $todo = new Todo($userId, $title, $notes, 0, $complete, $id);
            $todo = Todo::save($todo);
            sendResponse($todo);
        } else if ($requestMethod === 'DELETE') {
            $userId = $requestData['user'];
            $todoId = $requestData['dataId'];
            $todo = new Todo(todoUserId: $userId, todoId: $todoId);
            $todo = Todo::delete($todo);
            sendResponse($todo);
        } else {
            sendResponse(null, 405, 'Method not allowed.');
        }
    } else {
        sendResponse(null, 403, 'Missing, invalid or expired token.');
    }
};

/* Call The EndPoint */
try {
    if (isset($endpoints[$endPoint])) {
        $endpoints[$endPoint]($requestMethod, $requestData);
    } else {
        $endpoints['404']($requestMethod, ['endPoint' => $endPoint]);
    }
} catch (Exception $e) {
    sendResponse(null, 500, $e->getMessage());
} catch (Error $e) {
    sendResponse(null, 500, $e->getMessage());
}
