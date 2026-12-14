<?php
namespace com\icemalta\jobapp\client\controller;

class AuthController extends Controller
{
    // Asks the API for a token. Returns the decoded response: ->data->user and ->data->token on success,
    // ->error on failure.
    public static function login(array $params, array $data): object
    {
        // TODO (checkpoint 07): POST the email and password to /login and return the decoded JSON.
        return new \stdClass();
    }

}
