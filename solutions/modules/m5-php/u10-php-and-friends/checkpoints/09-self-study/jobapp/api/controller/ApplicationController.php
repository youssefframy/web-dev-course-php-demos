<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\Application;
use com\icemalta\jobapp\api\model\Listing;
use PDOException;

class ApplicationController extends Controller
{
    // The applications of the user the token belongs to. Nobody sees anyone else's.
    public static function getAll(array $params, array $data): void
    {
        if (self::checkToken($data)) {
            self::sendResponse(data: Application::getAll((int) $data['api_user']));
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
        // An application that belongs to someone else is a 404, the same as one that does not exist.
        $application = Application::get(new Application(id: (int) $params['id']), (int) $data['api_user']);
        if ($application) {
            self::sendResponse(data: $application);
        } else {
            self::sendResponse(code: 404, error: 'Application not found.');
        }
    }

    public static function apply(array $params, array $data): void
    {
        if (!self::checkToken($data)) {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
            return;
        }
        $listingId = self::parseId($data['listingId'] ?? null);
        if ($listingId === null) {
            self::sendResponse(code: 400, error: 'A listingId is required.');
            return;
        }
        if (!Listing::get(new Listing(id: $listingId))) {
            self::sendResponse(code: 404, error: 'Listing not found.');
            return;
        }
        $userId = (int) $data['api_user'];
        try {
            $application = Application::save(new Application(userId: $userId, listingId: $listingId));
        } catch (PDOException $e) {
            // 23000: the UNIQUE (userId, listingId) index. You can only apply once for each job.
            if ($e->getCode() === '23000') {
                self::sendResponse(code: 409, error: 'You have already applied for this job.');
                return;
            }
            throw $e;
        }
        // Read it back, so the response includes the date the database stamped on it.
        self::sendResponse(data: Application::get($application, $userId), code: 201);
    }

    public static function delete(array $params, array $data): void
    {
        if (!self::checkToken($data)) {
            self::sendResponse(code: 403, error: 'Missing, invalid or expired token.');
            return;
        }
        $deleted = Application::delete(new Application(id: (int) $params['id']), (int) $data['api_user']);
        if ($deleted) {
            self::sendResponse(data: ['message' => 'Application deleted.']);
        } else {
            self::sendResponse(code: 404, error: 'Application not found.');
        }
    }
}
