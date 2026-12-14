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
        // TODO (checkpoint 04): return the id, email and accessLevel, but never the password.
        return [];
    }

    public static function save(User $user): User
    {
        // TODO (checkpoint 04): hash the password, then insert the user (id 0) or update it, and set the new id.
        return $user;
    }

    public static function authenticate(User $user): ?User
    {
        // TODO (checkpoint 04): find the user by email, check the password with password_verify(), return the user or null.
        return null;
    }

    public static function delete(User $user): bool
    {
        // TODO (checkpoint 04): delete the user with this id.
        return false;
    }

    // A user's job applications, newest first. This is a static method, so no object exists yet and
    // self::$db may still be null: we ask for the connection ourselves.
    public static function getApplications(User $user): array
    {
        // TODO (checkpoint 04): return the user's applications as an array of Application objects.
        return [];
    }

    // Account information: the email, the access level, and how many applications the user has made.
    public static function getInfo(User $user): ?object
    {
        // TODO (checkpoint 04): return the email, accessLevel and number of applications, or null if there is no such user.
        return null;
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
