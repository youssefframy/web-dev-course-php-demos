<?php
namespace com\icemalta\jobapp\api\helper;

class ApiHelper
{
    // Collects the data a client sent, whatever the HTTP method.
    // PHP fills $_GET and $_POST for us, but not for PATCH, PUT or DELETE, so those bodies are read by hand.
    public static function getRequestData(): array
    {
        $data = match ($_SERVER['REQUEST_METHOD'] ?? 'GET') {
            'GET' => $_GET,
            'POST' => $_POST,
            default => self::parseBody(),
        };

        // The user and token come only from the headers, never from the body or the query string.
        unset($data['api_user'], $data['api_token']);
        if (isset($_SERVER['HTTP_X_API_USER'])) {
            $data['api_user'] = (int) $_SERVER['HTTP_X_API_USER'];
        }
        if (isset($_SERVER['HTTP_X_API_KEY'])) {
            $data['api_token'] = $_SERVER['HTTP_X_API_KEY'];
        }
        return $data;
    }

    private static function parseBody(): array
    {
        parse_str(file_get_contents('php://input'), $body);
        return $body;
    }

    // Lets a browser on another origin call the API. The deck's client is PHP, so it does not need this,
    // but a JavaScript client (like TodoPal's) would. Answers the pre-flight OPTIONS request and stops.
    public static function handleCors(): void
    {
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            // Allow from any origin: fine for practice, too open for a real API.
            header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
            header('Vary: Origin');
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, X-Api-User, X-Api-Key');
            http_response_code(204);
            exit;
        }
    }
}
