<?php
namespace com\icemalta\jobapp\client\controller;

use Twig\Environment;

// Receives every request the browser makes, decides what to show or do, and talks to the API
// through the other controllers.
class RouteController extends Controller
{
    private static ?Environment $twig = null;
    private static string $colour = 'light';

    // The Twig environment is created in index.php and handed to us here.
    public static function setEnvironment(Environment $twig): void
    {
        // TODO (checkpoint 07): keep the Twig environment in self::$twig.
    }

    // Renders a Twig template and sends the HTML to the browser.
    public static function showView(string $view, ?array $params = []): void
    {
        // TODO (checkpoint 07): add currentView and colour to $params, then render "$view.twig" with Twig.
    }

    // TODO (checkpoint 07): authorise(callable $fn, array $params, array $data) runs $fn if the API says the
    // session's token is valid, and otherwise shows the login view, remembering the address the user wanted.
    private static function authorise(callable $fn, array $params = [], array $data = []): void
    {
        $fn($params, $data);
    }

    // TODO (checkpoint 07): return $path only if it is a path on this site (one leading "/", no "//", no backslash),
    // and "/" otherwise.
    private static function safePath(?string $path): string
    {
        return '/';
    }

    // TODO (checkpoint 07): send a Location header to a safe path and stop the script.
    private static function redirect(string $path): never
    {
        exit;
    }

    // TODO (checkpoint 07): store [$type => $message] in $_SESSION['flash'] for the next page.
    private static function flash(string $type, string $message): void
    {
    }

    // TODO (checkpoint 07): set a 404 status and show the "error" view with a heading and a message.
    private static function notFound(array $params): void
    {
    }

    public static function viewLogin(array $params, array $data): void
    {
        // TODO (checkpoint 07): show the login view.
    }

    public static function viewListings(array $params, array $data): void
    {
        // TODO (checkpoint 07): authorise the user, get the listings from the API and show the listings view.
    }

    public static function actionLogin(array $params, array $data): void
    {
        // TODO (checkpoint 07): log in through the API, keep the user and token in the session, and send the
        // user to the page they wanted. If login fails, show the login view again with an error.
    }


}
