<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\User;
use PDOException;

class UserController extends Controller
{
    public static function register(array $params, array $data): void
    {
        $email = trim(self::input($data, 'email'));
        $password = self::input($data, 'password');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            self::sendResponse(code: 400, error: 'A valid email address and a password of at least 8 characters are required.');
            return;
        }
        try {
            $user = User::save(new User(email: $email, password: $password));
        } catch (PDOException $e) {
            // 23000 is an integrity constraint violation: here, the UNIQUE index on email.
            if ($e->getCode() === '23000') {
                self::sendResponse(code: 409, error: 'An account with that email address already exists.');
                return;
            }
            throw $e;
        }
        self::sendResponse(data: $user, code: 201);
    }

    public static function getApplications(array $params, array $data): void
    {
        if (self::checkToken($data)) {
            $user = new User(id: (int) $data['api_user']);
            self::sendResponse(data: User::getApplications($user));
        } else {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
        }
    }

    public static function getInfo(array $params, array $data): void
    {
        if (self::checkToken($data)) {
            $user = new User(id: (int) $data['api_user']);
            $info = User::getInfo($user);
            if ($info) {
                self::sendResponse(data: $info);
            } else {
                self::sendResponse(code: 404, error: 'User not found.');
            }
        } else {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
        }
    }
}
