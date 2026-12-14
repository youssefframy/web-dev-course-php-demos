<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\Listing;

class ListingController extends Controller
{
    public static function getAll(array $params, array $data): void
    {
        if (self::checkToken($data)) {
            self::sendResponse(data: Listing::getAll());
        } else {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
        }
    }

    public static function get(array $params, array $data): void
    {
        if (!self::checkToken($data)) {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
            return;
        }
        $listing = Listing::get(new Listing(id: (int) $params['id']));
        if ($listing) {
            self::sendResponse(data: $listing);
        } else {
            self::sendResponse(code: 404, error: 'Listing not found.');
        }
    }

}
