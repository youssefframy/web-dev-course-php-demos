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
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'SELECT userId, listingId, appDate, id FROM Application WHERE id = :id AND userId = :userId';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('id', $application->getId());
        $sth->bindValue('userId', $userId);
        $sth->execute();
        $found = $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Application(...$fields));
        return $found[0] ?? null;
    }

    // Every application made by one user, newest first.
    public static function getAll(int $userId): array
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'SELECT userId, listingId, appDate, id FROM Application WHERE userId = :userId ORDER BY appDate DESC, id DESC';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $userId);
        $sth->execute();
        return $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Application(...$fields));
    }

    public static function save(Application $application): Application
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'INSERT INTO Application(userId, listingId) VALUES (:userId, :listingId)';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $application->getUserId());
        $sth->bindValue('listingId', $application->getListingId());
        $sth->execute();
        if ($sth->rowCount() > 0) {
            $application->setId((int) self::$db->lastInsertId());
        }
        return $application;
    }

    // Deletes an application, but only if it belongs to the user in $userId.
    public static function delete(Application $application, int $userId): bool
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'DELETE FROM Application WHERE id = :id AND userId = :userId';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('id', $application->getId());
        $sth->bindValue('userId', $userId);
        $sth->execute();
        return $sth->rowCount() > 0;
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
