<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\User;
use PDOException;

class UserController extends Controller
{
    public static function register(array $params, array $data): void
    {
        // TODO (checkpoint 04): validate the email and password (400), save the user, answer 201 with the user.
        // A duplicate email is a 409.
    }

    public static function getApplications(array $params, array $data): void
    {
        // TODO (checkpoint 04): if the token is valid, send the user's applications. Otherwise 403.
    }

    public static function getInfo(array $params, array $data): void
    {
        // TODO (checkpoint 04): if the token is valid, send the user's account information. Otherwise 403.
    }
}
