<?php
namespace com\icemalta\jobapp\client\controller;

class ListingController extends Controller
{
    public static function getListings(array $params, array $data): object
    {
        return self::decode(self::req('GET', '/listing'));
    }

    public static function getListing(array $params, array $data): object
    {
        return self::decode(self::req('GET', "/listing/{$params['id']}"));
    }

}
