<?php
namespace com\icemalta\jobapp\api\model;

use JsonSerializable;
use PDO;

class Listing implements JsonSerializable
{
    private static $db;

    // The order of these parameters matches the order of the columns we SELECT, so that
    // PDO::FETCH_FUNC can pass a row straight to the constructor.
    public function __construct(
        private string $jobTitle = '',
        private string $company = '',
        private string $location = '',
        private string $description = '',
        private string $requirements = '',
        private string $companyImage = '',
        private ?string $postDate = null,
        private string $wageIndication = '',
        private int $id = 0,
    ) {
        self::$db = DBConnect::getInstance()->getConnection();
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'jobTitle' => $this->jobTitle,
            'company' => $this->company,
            'location' => $this->location,
            'description' => $this->description,
            'requirements' => $this->requirements,
            'companyImage' => $this->companyImage,
            'postDate' => $this->postDate,
            'wageIndication' => $this->wageIndication,
        ];
    }

    // One listing, or null if there is no listing with that id.
    public static function get(Listing $listing): ?Listing
    {
        // TODO (checkpoint 06): return the listing with this id, or null if there is none.
        return null;
    }

    // Every listing, newest first.
    public static function getAll(): array
    {
        // TODO (checkpoint 06): return every listing, newest first, as an array of Listing objects.
        return [];
    }


    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): self
    {
        $this->id = $id;
        return $this;
    }
}
