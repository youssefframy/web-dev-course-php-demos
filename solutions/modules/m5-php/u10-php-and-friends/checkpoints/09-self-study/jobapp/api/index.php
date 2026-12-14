<?php
namespace com\icemalta\jobapp\api;

use AltoRouter;
use com\icemalta\jobapp\api\helper\ApiHelper;
use Throwable;

// The only require in the whole project: it loads Composer's autoloader, and the autoloader does the rest.
require __DIR__ . '/vendor/autoload.php';

/** BASIC SETTINGS ------------------------------------------------------------------------------ */
$BASE_URI = '/jobapp/api';
header('Content-Type: application/json; charset=UTF-8');
ApiHelper::handleCors();
/** --------------------------------------------------------------------------------------------- */

$router = new AltoRouter();
$router->setBasePath($BASE_URI);

/** Basic Test Route ---------------------------------------------------------------------------- */
$router->map('GET', '/', 'AuthController#connectionTest', 'test');
/** --------------------------------------------------------------------------------------------- */

/** User Management Routes ---------------------------------------------------------------------- */
$router->map('POST', '/user', 'UserController#register', 'user_register');
$router->map('GET', '/user', 'UserController#getInfo', 'user_info');
$router->map('GET', '/user/applications', 'UserController#getApplications', 'user_get_applications');
/** --------------------------------------------------------------------------------------------- */

/** Authentication Routes ----------------------------------------------------------------------- */
$router->map('POST', '/login', 'AuthController#login', 'auth_login');
$router->map('POST', '/logout', 'AuthController#logout', 'auth_logout');
$router->map('GET', '/token', 'AuthController#verifyToken', 'auth_verify_token');
/** --------------------------------------------------------------------------------------------- */

/** Listing Routes ------------------------------------------------------------------------------ */
$router->map('GET', '/listing', 'ListingController#getAll', 'listing_get_all');
$router->map('GET', '/listing/[i:id]', 'ListingController#get', 'listing_get');
$router->map('POST', '/listing', 'ListingController#add', 'listing_add');
/** --------------------------------------------------------------------------------------------- */

/** Application Routes -------------------------------------------------------------------------- */
$router->map('GET', '/application', 'ApplicationController#getAll', 'application_get_all');
$router->map('GET', '/application/[i:id]', 'ApplicationController#get', 'application_get');
$router->map('POST', '/application', 'ApplicationController#apply', 'application_apply');
$router->map('DELETE', '/application/[i:id]', 'ApplicationController#delete', 'application_delete');
/** --------------------------------------------------------------------------------------------- */

/** Route Matching ------------------------------------------------------------------------------ */
$match = $router->match();

if (is_array($match)) {
    // The target looks like AuthController#login: a class name, a #, and a static method.
    [$class, $action] = explode('#', $match['target']);
    $params = $match['params'];
    $requestData = ApiHelper::getRequestData();
    try {
        // __NAMESPACE__ is com\icemalta\jobapp\api, so this calls, for example,
        // com\icemalta\jobapp\api\controller\AuthController::login($params, $requestData)
        call_user_func_array(__NAMESPACE__ . "\\controller\\$class::$action", [$params, $requestData]);
    } catch (Throwable $e) {
        // The details go to the server's log (the terminal running php -S), not to the client.
        error_log((string) $e);
        http_response_code(500);
        echo json_encode(['error' => 'Internal server error.']);
    }
} else {
    http_response_code(404);
    echo json_encode(['error' => 'Endpoint not found.']);
}
/** --------------------------------------------------------------------------------------------- */
