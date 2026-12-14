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
        // TODO (checkpoint 06): if the token is valid, send the applications of the token's user. Otherwise 403.
    }

    public static function get(array $params, array $data): void
    {
        // TODO (checkpoint 06): send the application with the id in $params['id'], if it belongs to the token's user.
    }

    public static function apply(array $params, array $data): void
    {
        // TODO (checkpoint 06): check the token (403), read listingId (400), check the listing exists (404),
        // save the application (409 if the user has already applied), and answer 201 with it.
    }

}
