<?php
namespace com\icemalta\jobapp\client\controller;

class Controller
{
    // The address of the API. The client never touches the database: it asks the API.
    protected const BASE_URL = 'http://localhost:8000/jobapp/api';

    // Sends a request to the API with cURL and returns the raw JSON text (or false if the API is unreachable).
    public static function req(string $method, string $endpoint, mixed $data = []): bool|string
    {
        $url = self::BASE_URL . $endpoint;
        $curl = curl_init($url);
        // Without this option, curl_exec() would print the response and return true.
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_TIMEOUT, 10);

        switch ($method) {
            case 'POST':
                curl_setopt($curl, CURLOPT_POST, true);
                curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
                break;
            case 'GET':
                break;
            default:
                // DELETE and any other verb.
                curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $method);
                break;
        }

        // Prove who we are. A user who has logged in has the details in the session. A user who is
        // just logging in has no session yet, so the details may be in the data we were given.
        if (isset($_SESSION['api_user']) && isset($_SESSION['api_token'])) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                "X-Api-Key: {$_SESSION['api_token']}",
                "X-Api-User: {$_SESSION['api_user']}"
            ]);
        } elseif (is_array($data) && isset($data['api_user']) && isset($data['api_token'])) {
            curl_setopt($curl, CURLOPT_HTTPHEADER, [
                "X-Api-Key: {$data['api_token']}",
                "X-Api-User: {$data['api_user']}"
            ]);
        }

        // curl_close() is not needed: the handle is freed when $curl goes out of scope (and PHP 8.5 deprecates it).
        return curl_exec($curl);
    }

    // The API answers with JSON text. This turns it into an object, or into an error object if the API
    // could not be reached or sent something that is not JSON.
    protected static function decode(bool|string $json): object
    {
        $result = is_string($json) ? json_decode($json, false) : null;
        return is_object($result) ? $result : (object) ['error' => 'The API did not answer.'];
    }

    // Asks the API whether the token in the session is still valid.
    public static function checkToken(): bool
    {
        if (!isset($_SESSION['api_user']) || !isset($_SESSION['api_token'])) {
            return false;
        }
        $result = json_decode((string) self::req('GET', '/token'), false);
        return $result->data->valid ?? false;
    }
}
