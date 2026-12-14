<?php
namespace com\icemalta\jobapp\api\model;

use JsonSerializable;
use PDO;

class Application implements JsonSerializable
{
    private static $db;

    // The order of these parameters matches the order of the columns we SELECT, so that
    // PDO::FETCH_FUNC can pass a row straight to the constructor.
    public function __construct(
        private int $userId = 0,
        private int $listingId = 0,
        private ?string $appDate = null,
        private int $id = 0
    ) {
        self::$db = DBConnect::getInstance()->getConnection();
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'userId' => $this->userId,
            'listingId' => $this->listingId,
            'appDate' => $this->appDate
        ];
    }

    // One application, but only if it belongs to the user in $userId.
    public static function get(Application $application, int $userId): ?Application
    {
        // TODO (checkpoint 06): return the application with this id if it belongs to $userId, or null.
        return null;
    }

    // Every application made by one user, newest first.
    public static function getAll(int $userId): array
    {
        // TODO (checkpoint 06): return the applications made by $userId.
        return [];
    }

    public static function save(Application $application): Application
    {
        // TODO (checkpoint 06): insert the application and set its new id.
        return $application;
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

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getListingId(): int
    {
        return $this->listingId;
    }
}
