<?php
namespace com\icemalta\jobapp\client;

use AltoRouter;
use com\icemalta\jobapp\client\controller\RouteController;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

session_start();
require __DIR__ . '/vendor/autoload.php';

/** Static Routing ------------------------------------------------------------------------------ */
// PHP's built-in server runs this file for every URL. If the URL is a real file (CSS, an image, the
// Bootstrap files), returning false tells the server to send that file instead of running the router.
if (PHP_SAPI == 'cli-server') {
    $url = parse_url($_SERVER['REQUEST_URI']);
    $file = __DIR__ . $url['path'];
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}
/** --------------------------------------------------------------------------------------------- */

$loader = new FilesystemLoader(__DIR__ . '/templates');
$twig = new Environment($loader);
RouteController::setEnvironment($twig);

$router = new AltoRouter();

/** Action Routes ------------------------------------------------------------------------------- */
$router->map('POST', '/action/login', 'RouteController#actionLogin', 'action_login');
$router->map('GET', '/action/logout', 'RouteController#actionLogout', 'action_logout');
$router->map('POST', '/action/register', 'RouteController#actionRegister', 'action_register');
$router->map('POST', '/action/apply', 'RouteController#actionApply', 'action_apply');
$router->map('POST', '/action/withdraw', 'RouteController#actionWithdraw', 'action_withdraw');
$router->map('POST', '/action/add-listing', 'RouteController#actionAddListing', 'action_add_listing');
/** --------------------------------------------------------------------------------------------- */

/** View Routes --------------------------------------------------------------------------------- */
$router->map('GET', '/', 'RouteController#viewListings', 'view_listings');
$router->map('GET', '/login', 'RouteController#viewLogin', 'view_login');
$router->map('GET', '/register', 'RouteController#viewRegister', 'view_register');
$router->map('GET', '/listing/[i:id]', 'RouteController#viewListing', 'view_listing');
$router->map('GET', '/account', 'RouteController#viewAccount', 'view_account');
$router->map('GET', '/applications', 'RouteController#viewApplications', 'view_applications');
$router->map('GET', '/colour/[a:colour]', 'RouteController#setColourMode', 'view_colour');
$router->map('GET', '/admin/listing', 'RouteController#viewAddListing', 'view_add_listing');
/** --------------------------------------------------------------------------------------------- */

$match = $router->match();

if (is_array($match)) {
    [$class, $action] = explode('#', $match['target']);
    $params = $match['params'];
    // Form fields arrive in $_POST, and anything in the query string in $_GET.
    $data = array_merge($_GET, $_POST);
    call_user_func_array(__NAMESPACE__ . "\\controller\\$class::$action", [$params, $data]);
} else {
    http_response_code(404);
    RouteController::showView('error', ['heading' => 'Not found', 'message' => 'There is no such page.']);
}
