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

/* EndPoint Handlers */
$endpoints['/'] = function (string $requestMethod, array $requestData): void {
    sendResponse('Welcome to TodoPal API!');
};

$endpoints['404'] = function (string $requestMethod, array $requestData): void {
    sendResponse(null, 404, 'Endpoint ' . ($requestData['endPoint'] ?? '') . ' not found.');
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
