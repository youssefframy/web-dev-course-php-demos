<?php
namespace com\icemalta\todopal\model;

require 'com/icemalta/todopal/model/DBConnect.php';

use \JsonSerializable;
use \PDO;
use com\icemalta\todopal\model\DBConnect;

class User implements JsonSerializable
{
    private static $db;
    private int $id;
    private $email;
    private $password;
    private $accessLevel = 'user';

    public function __construct(string $email, string $password, ?string $accessLevel = 'user', ?int $id = 0)
    {
        $this->email = $email;
        $this->password = $password;
        $this->accessLevel = $accessLevel ?? 'user';
        $this->id = $id ?? 0;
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
        if ($user->getId() === 0) {
            // Insert
            $sql = 'INSERT INTO User(email, password, accessLevel) VALUES (:email, :password, :accessLevel)';
            $sth = self::$db->prepare($sql);
            $sth->bindValue('password', password_hash($user->password, PASSWORD_DEFAULT));
        } else {
            // Update. An empty password means "keep the one already stored" (COALESCE picks the first non-null value).
            $sql = 'UPDATE User SET email = :email, password = COALESCE(:password, password), accessLevel = :accessLevel WHERE id = :id';
            $sth = self::$db->prepare($sql);
            $sth->bindValue('id', $user->getId());
            $sth->bindValue('password', $user->password === '' ? null : password_hash($user->password, PASSWORD_DEFAULT));
        }
        $sth->bindValue('email', $user->getEmail());
        $sth->bindValue('accessLevel', $user->accessLevel);
        $sth->execute();

        if ($user->getId() === 0) {
            $user->setId(self::$db->lastInsertId());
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
            // The returned user has no password: it has been checked, and is not needed again.
            return new User(
                $result->email,
                '',
                $result->accessLevel,
                $result->id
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

    public static function getById(int $id): ?User
    {
        // No object exists yet, so no constructor has set $db. Ask for the connection here.
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'SELECT id, email, accessLevel FROM User WHERE id = :id';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('id', $id);
        $sth->execute();
        $row = $sth->fetch(PDO::FETCH_OBJ);
        return $row ? new User($row->email, '', $row->accessLevel, $row->id) : null;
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

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getAccessLevel(): string
    {
        return $this->accessLevel;
    }

    public function setAccessLevel(string $accessLevel): self
    {
        $this->accessLevel = $accessLevel;
        return $this;
    }
}