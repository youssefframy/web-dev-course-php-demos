<?php
namespace com\icemalta\todopal\model;

use \PDO;
use \JsonSerializable;
use com\icemalta\todopal\model\DBConnect;

class AccessToken implements JsonSerializable
{
    private static $db;
    private int $userId;
    private string $token;

    public function __construct(int $userId, ?string $token = null)
    {
        $this->userId = $userId;
        $this->token = $token ?? str_replace("=", "", base64_encode(random_bytes(160 / 8)));
        self::$db = DBConnect::getInstance()->getConnection();
    }

    public function jsonSerialize(): array
    {
        return [
            'token' => $this->token
        ];
    }

    public static function save(AccessToken $accessToken): AccessToken
    {
        $sql = 'INSERT INTO AccessToken(userId, token) VALUES (:userId, :token)';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $accessToken->getUserId());
        $sth->bindValue('token', $accessToken->getToken());
        $sth->execute();
        return $accessToken;
    }

    // A token is valid for one hour. The age is worked out by the database, which also stamped the token,
    // so PHP and MariaDB cannot disagree about the time zone.
    public static function verify(AccessToken $accessToken): bool
    {
        $sql = 'SELECT COUNT(*) FROM AccessToken
                WHERE userId = :userId AND token = :token AND birth > NOW() - INTERVAL 1 HOUR';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $accessToken->getUserId());
        $sth->bindValue('token', $accessToken->getToken());
        $sth->execute();
        return $sth->fetchColumn() > 0;
    }

    public static function delete(AccessToken $accessToken): bool
    {
        $sql = 'DELETE FROM AccessToken WHERE userId = :userId';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $accessToken->getUserId());
        $sth->execute();
        return $sth->rowCount() > 0;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;
        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }
}