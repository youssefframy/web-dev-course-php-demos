<?php
namespace com\icemalta\jobapp\client\controller;

class AuthController extends Controller
{
    // Asks the API for a token. Returns the decoded response: ->data->user and ->data->token on success,
    // ->error on failure.
    public static function login(array $params, array $data): object
    {
        $payload = [
            'email' => $data['email'] ?? '',
            'password' => $data['password'] ?? ''
        ];
        return self::decode(self::req('POST', '/login', $payload));
    }

    public static function logout(): void
    {
        // Tell the API to forget the token, then forget it ourselves too.
        if (isset($_SESSION['api_token'])) {
            self::req('POST', '/logout');
        }
        $_SESSION = [];
        session_destroy();
    }
}
