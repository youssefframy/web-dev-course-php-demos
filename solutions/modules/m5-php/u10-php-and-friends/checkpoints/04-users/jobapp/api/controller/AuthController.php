<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\AccessToken;
use com\icemalta\jobapp\api\model\User;

class AuthController extends Controller
{
    // A route to check that the API is alive.
    public static function connectionTest(array $params, array $data): void
    {
        self::sendResponse(data: 'Welcome to the JobApp API!');
    }

    public static function login(array $params, array $data): void
    {
        // TODO (checkpoint 05): authenticate the user, create and save a token, and send back the user id and token.
        // Answer 401 'Login failed.' if the details are wrong.
    }

    public static function logout(array $params, array $data): void
    {
        // TODO (checkpoint 05): if the token is valid, delete it and say the user has been logged out. Otherwise 403.
    }

    public static function verifyToken(array $params, array $data): void
    {
        // TODO (checkpoint 05): send back {"valid": true} or {"valid": false}, using checkToken().
    }
}
