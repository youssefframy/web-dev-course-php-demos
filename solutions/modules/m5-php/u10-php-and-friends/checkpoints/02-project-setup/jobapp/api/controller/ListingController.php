<?php
namespace com\icemalta\jobapp\api\controller;

use com\icemalta\jobapp\api\model\Listing;

class ListingController extends Controller
{
    public static function getAll(array $params, array $data): void
    {
        // TODO (checkpoint 06): if the token is valid, send every listing. Otherwise 403.
    }

    public static function get(array $params, array $data): void
    {
        // TODO (checkpoint 06): if the token is valid, send the listing with the id in $params['id'].
        // Answer 404 if there is no such listing, and 403 if the token is bad.
    }

}
