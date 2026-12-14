<?php
namespace com\icemalta\jobapp\client\controller;

class UserController extends Controller
{
    public static function register(array $params, array $data): object
    {
        $payload = [
            'email' => $data['email'] ?? '',
            'password' => $data['password'] ?? ''
        ];
        return self::decode(self::req('POST', '/user', $payload));
    }

    public static function getInfo(array $params, array $data): object
    {
        return self::decode(self::req('GET', '/user'));
    }

    // The user's applications, each with the listing it was for.
    public static function getApplications(array $params, array $data): object
    {
        $result = self::decode(self::req('GET', '/user/applications'));
        foreach ($result->data ?? [] as $application) {
            $listing = ListingController::getListing(['id' => $application->listingId], $data);
            $application->listing = $listing->data ?? null;
        }
        return $result;
    }

    public static function apply(array $params, array $data): object
    {
        $payload = [
            'listingId' => $data['listingId'] ?? ''
        ];
        return self::decode(self::req('POST', '/application', $payload));
    }

    public static function withdraw(array $params, array $data): object
    {
        return self::decode(self::req('DELETE', '/application/' . (int) ($data['applicationId'] ?? 0)));
    }
}
