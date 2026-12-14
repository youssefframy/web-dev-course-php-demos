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
        self::$twig = $twig;
    }

    // Renders a Twig template and sends the HTML to the browser.
    public static function showView(string $view, ?array $params = []): void
    {
        // A one-off message left by the previous request (see flash()) is shown once and then forgotten.
        if (isset($_SESSION['flash'])) {
            $params = array_merge($params, $_SESSION['flash']);
            unset($_SESSION['flash']);
        }
        $params['currentView'] = ucfirst($view);
        $params['colour'] = $_SESSION['colour'] ?? self::$colour;
        $params['isAdmin'] = ($_SESSION['api_level'] ?? '') === 'admin';
        echo self::$twig->render("$view.twig", $params);
    }

    // Runs $fn if the user is logged in. Otherwise shows the login page, remembering where the user was
    // going so that logging in takes them there.
    private static function authorise(callable $fn, array $params = [], array $data = []): void
    {
        if (Controller::checkToken()) {
            $params['loggedIn'] = true;
            $fn($params, $data);
        } else {
            unset($_SESSION['api_user'], $_SESSION['api_token']);
            $params['redirect'] = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
                ? self::safePath($_SERVER['REQUEST_URI'] ?? '/')
                : '/';
            self::showView('login', $params);
        }
    }

    // Only ever redirect to a path on our own site. A value like https://evil.example or //evil.example
    // could otherwise send a user who has just logged in to someone else's page.
    private static function safePath(?string $path): string
    {
        if ($path === null || !str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, '\\')) {
            return '/';
        }
        return $path;
    }

    private static function redirect(string $path): never
    {
        header('Location: ' . self::safePath($path));
        exit;
    }

    // Keeps a message for the next page the user sees (so it survives a redirect).
    private static function flash(string $type, string $message): void
    {
        $_SESSION['flash'] = [$type => $message];
    }

    // Shows the error view with a 404 status.
    private static function notFound(array $params): void
    {
        http_response_code(404);
        self::showView('error', $params + ['heading' => 'Not found', 'message' => 'We could not find what you were looking for.']);
    }

    public static function viewLogin(array $params, array $data): void
    {
        self::showView('login', $params);
    }

    public static function viewListings(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $params['listings'] = ListingController::getListings($params, $data)->data ?? [];
            self::showView('listings', $params);
        }, $params, $data);
    }

    public static function actionLogin(array $params, array $data): void
    {
        $result = AuthController::login($params, $data);
        if (isset($result->data->token)) {
            // A new session id after logging in stops anyone who knew the old one from using the session.
            session_regenerate_id(true);
            $_SESSION['api_user'] = $result->data->user;
            $_SESSION['api_token'] = $result->data->token;
            $_SESSION['api_level'] = $result->data->accessLevel ?? 'user';
            self::redirect($data['redirect'] ?? '/');
        } else {
            self::showView('login', [
                'error' => 'Login failed. Please try again.',
                'redirect' => self::safePath($data['redirect'] ?? '/')
            ]);
        }
    }

    public static function viewListing(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $listing = ListingController::getListing($params, $data)->data ?? null;
            if ($listing === null) {
                self::notFound($params);
                return;
            }
            $params['listing'] = $listing;
            self::showView('listing', $params);
        }, $params, $data);
    }

    public static function viewAccount(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $params['account'] = UserController::getInfo($params, $data)->data ?? null;
            self::showView('account', $params);
        }, $params, $data);
    }

    public static function viewApplications(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $params['applications'] = UserController::getApplications($params, $data)->data ?? [];
            self::showView('applications', $params);
        }, $params, $data);
    }

    public static function viewRegister(array $params, array $data): void
    {
        self::showView('register', $params);
    }

    public static function actionRegister(array $params, array $data): void
    {
        $result = UserController::register($params, $data);
        if (isset($result->data)) {
            self::showView('login', ['success' => 'Registration succeeded! You can now log in.']);
        } else {
            // The API's message is safe to show: it says things like "an account with that email already exists".
            self::showView('register', ['error' => $result->error ?? 'Registration failed. Please try again.']);
        }
    }

    public static function actionLogout(array $params, array $data): void
    {
        AuthController::logout();
        // The session is gone, so start a new one to carry the message.
        session_start();
        self::flash('success', 'You have been logged out.');
        self::redirect('/login');
    }

    public static function actionApply(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $result = UserController::apply($params, $data);
            if (isset($result->data)) {
                self::flash('success', 'Your application has been registered!');
            } else {
                self::flash('error', $result->error ?? 'Your application has failed. Please try again.');
            }
            self::redirect('/applications');
        }, $params, $data);
    }

    // Switches between the light and dark themes, then goes back to the page the user was on.
    public static function setColourMode(array $params, array $data): void
    {
        if (in_array($params['colour'], ['light', 'dark'], true)) {
            $_SESSION['colour'] = $params['colour'];
        }
        $referer = parse_url($_SERVER['HTTP_REFERER'] ?? '/');
        $back = ($referer['path'] ?? '/') . (isset($referer['query']) ? '?' . $referer['query'] : '');
        self::redirect($back);
    }

    public static function actionWithdraw(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $result = UserController::withdraw($params, $data);
            if (isset($result->data)) {
                self::flash('success', 'Your application has been withdrawn.');
            } else {
                self::flash('error', $result->error ?? 'We could not withdraw that application.');
            }
            self::redirect('/applications');
        }, $params, $data);
    }

    public static function viewAddListing(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            if (($_SESSION['api_level'] ?? '') !== 'admin') {
                http_response_code(403);
                self::showView('error', $params + ['heading' => 'Not allowed', 'message' => 'Only administrators can add listings.']);
                return;
            }
            self::showView('add-listing', $params);
        }, $params, $data);
    }

    public static function actionAddListing(array $params, array $data): void
    {
        self::authorise(function ($params, $data) {
            $result = ListingController::addListing($params, $data);
            if (isset($result->data)) {
                self::flash('success', 'The listing has been added.');
                self::redirect('/');
            }
            // The API refused (a missing field, or not an administrator): show the form again, filled in.
            $params['form'] = $data;
            $params['error'] = $result->error ?? 'The listing could not be added.';
            self::showView('add-listing', $params);
        }, $params, $data);
    }
}
