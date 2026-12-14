<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\AccessToken;

// The parent of every controller: the response function and a few helpers they all share.
class Controller
{
    // Every response has one shape: {"data": ...} when it worked, {"error": "..."} when it did not.
    protected static function sendResponse(mixed $data = null, int $code = 200, mixed $error = null): void
    {
        $response = [];
        if (!is_null($data)) {
            $response['data'] = $data;
        }
        if (!is_null($error)) {
            $response['error'] = $error;
        }
        // The status must be set before anything is echoed, because echoing sends the headers.
        http_response_code($code);
        echo json_encode((object) $response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    // True if the request carried a user id and a token that match, and the token is under an hour old.
    protected static function checkToken(array $data): bool
    {
        if (!isset($data['api_user']) || !isset($data['api_token'])) {
            return false;
        }
        $token = new AccessToken((int) $data['api_user'], (string) $data['api_token']);
        return AccessToken::verify($token);
    }

    // Reads a request field as a string. A missing field, or one sent as an array, gives ''.
    protected static function input(array $data, string $key): string
    {
        $value = $data[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    // Turns an id from the URL or the body into a positive integer, or null if it is not one.
    protected static function parseId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : $id;
    }
}
