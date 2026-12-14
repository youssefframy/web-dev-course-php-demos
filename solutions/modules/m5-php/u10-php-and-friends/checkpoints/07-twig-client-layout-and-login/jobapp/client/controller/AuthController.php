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

}
