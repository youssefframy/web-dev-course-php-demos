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

    public static function addListing(array $params, array $data): object
    {
        $payload = [
            'jobTitle' => $data['jobTitle'] ?? '',
            'company' => $data['company'] ?? '',
            'location' => $data['location'] ?? '',
            'wageIndication' => $data['wageIndication'] ?? '',
            'companyImage' => $data['companyImage'] ?? '',
            'description' => $data['description'] ?? '',
            'requirements' => $data['requirements'] ?? ''
        ];
        return self::decode(self::req('POST', '/listing', $payload));
    }
}
