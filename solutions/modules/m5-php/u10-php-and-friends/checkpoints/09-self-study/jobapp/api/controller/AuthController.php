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
        $email = trim(self::input($data, 'email'));
        $password = self::input($data, 'password');
        $user = User::authenticate(new User(email: $email, password: $password));
        if ($user) {
            $token = AccessToken::save(new AccessToken($user->getId()));
            self::sendResponse(data: [
                'user' => $user->getId(),
                'token' => $token->getToken(),
                'accessLevel' => $user->getAccessLevel()
            ]);
        } else {
            // The message never says whether the email or the password was wrong.
            self::sendResponse(code: 401, error: 'Login failed.');
        }
    }

    public static function logout(array $params, array $data): void
    {
        if (self::checkToken($data)) {
            AccessToken::delete(new AccessToken((int) $data['api_user']));
            self::sendResponse(data: ['message' => 'You have been logged out.']);
        } else {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
        }
    }

    public static function verifyToken(array $params, array $data): void
    {
        self::sendResponse(data: ['valid' => self::checkToken($data)]);
    }
}
