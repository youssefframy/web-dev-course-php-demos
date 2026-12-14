<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\Listing;
use com\icemalta\jobapp\api\model\User;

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

    // Only an administrator may add listings.
    public static function add(array $params, array $data): void
    {
        if (!self::checkToken($data)) {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
            return;
        }
        $info = User::getInfo(new User(id: (int) $data['api_user']));
        if (!$info || $info->accessLevel !== 'admin') {
            self::sendResponse(code: 403, error: 'Only administrators can add listings.');
            return;
        }
        $jobTitle = trim(self::input($data, 'jobTitle'));
        $company = trim(self::input($data, 'company'));
        $location = trim(self::input($data, 'location'));
        if ($jobTitle === '' || $company === '' || $location === '') {
            self::sendResponse(code: 400, error: 'A job title, company and location are required.');
            return;
        }
        $listing = Listing::save(new Listing(
            jobTitle: $jobTitle,
            company: $company,
            location: $location,
            description: self::input($data, 'description'),
            requirements: self::input($data, 'requirements'),
            companyImage: trim(self::input($data, 'companyImage')),
            wageIndication: trim(self::input($data, 'wageIndication'))
        ));
        self::sendResponse(data: $listing, code: 201);
    }
}
