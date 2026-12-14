<?php
namespace com\icemalta\jobapp\api\model;

use JsonSerializable;
use PDO;

class User implements JsonSerializable
{
    private static $db;

    public function __construct(
        private string $email = '',
        private string $password = '',
        private string $accessLevel = 'user',
        private int $id = 0
    ) {
        self::$db = DBConnect::getInstance()->getConnection();
    }

    // The password is deliberately left out: it must never be sent to a client.
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'accessLevel' => $this->accessLevel
        ];
    }

    public static function save(User $user): User
    {
        $hashed = password_hash($user->password, PASSWORD_DEFAULT);
        if ($user->getId() === 0) {
            // Insert
            $sql = 'INSERT INTO User(email, password, accessLevel) VALUES (:email, :password, :accessLevel)';
            $sth = self::$db->prepare($sql);
        } else {
            // Update
            $sql = 'UPDATE User SET email = :email, password = :password, accessLevel = :accessLevel WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue('id', $user->getId());
        }
        $sth->bindValue('email', $user->getEmail());
        $sth->bindValue('password', $hashed);
        $sth->bindValue('accessLevel', $user->accessLevel);
        $sth->execute();

        if ($sth->rowCount() > 0 && $user->getId() === 0) {
            $user->setId((int) self::$db->lastInsertId());
        }
        return $user;
    }

    public static function authenticate(User $user): ?User
    {
        $sql = 'SELECT * FROM User WHERE email = :email';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('email', $user->email);
        $sth->execute();
        $result = $sth->fetch(PDO::FETCH_OBJ);

        if ($result && password_verify($user->password, $result->password)) {
            // The hash stays in the database: the user we hand back has no password.
            return new User(
                email: $result->email,
                accessLevel: $result->accessLevel,
                id: $result->id
            );
        }
        return null;
    }

    public static function delete(User $user): bool
    {
        $sql = 'DELETE FROM User WHERE id = :id';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('id', $user->getId());
        $sth->execute();
        return $sth->rowCount() > 0;
    }

    // A user's job applications, newest first. This is a static method, so no object exists yet and
    // self::$db may still be null: we ask for the connection ourselves.
    public static function getApplications(User $user): array
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'SELECT userId, listingId, appDate, id FROM Application WHERE userId = :userId ORDER BY appDate DESC, id DESC';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $user->getId());
        $sth->execute();
        return $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Application(...$fields));
    }

    // Account information: the email, the access level, and how many applications the user has made.
    public static function getInfo(User $user): ?object
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = <<<'SQL'
            SELECT
                User.email,
                User.accessLevel,
                COUNT(Application.id) AS applications
            FROM
                User
                LEFT JOIN Application ON Application.userId = User.id
            WHERE
                User.id = :userId
            GROUP BY
                User.email, User.accessLevel
            SQL;
        $sth = self::$db->prepare($sql);
        $sth->bindValue('userId', $user->getId());
        $sth->execute();
        $result = $sth->fetch(PDO::FETCH_OBJ);
        if ($result) {
            $result->applications = (int) $result->applications;
        }
        return $result ?: null;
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

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getAccessLevel(): string
    {
        return $this->accessLevel;
    }
}
