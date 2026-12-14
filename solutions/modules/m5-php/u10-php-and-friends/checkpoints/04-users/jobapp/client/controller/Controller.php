<?php
namespace com\icemalta\jobapp\client\controller;

class Controller
{
    // The address of the API. The client never touches the database: it asks the API.
    protected const BASE_URL = 'http://localhost:8000/jobapp/api';

    // Sends a request to the API with cURL and returns the raw JSON text (or false if the API is unreachable).
    public static function req(string $method, string $endpoint, mixed $data = []): bool|string
    {
        // TODO (checkpoint 07): send the request to the API with cURL and return the response text.
        return false;
    }

    // The API answers with JSON text. This turns it into an object, or into an error object if the API
    // could not be reached or sent something that is not JSON.
    protected static function decode(bool|string $json): object
    {
        // TODO (checkpoint 07): decode the JSON text into an object.
        return new \stdClass();
    }

    // Asks the API whether the token in the session is still valid.
    public static function checkToken(): bool
    {
        // TODO (checkpoint 07): false if there is no user or token in the session, otherwise ask the API.
        return false;
    }
}
