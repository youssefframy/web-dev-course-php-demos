<?php
require_once 'DBConnect.php';

// A model: an object that carries a note's values, plus static methods that read and write the database.
class Note implements JsonSerializable
{
    public function __construct(private string $text = '', private int $id = 0)
    {
    }

    // The static methods run before any Note exists, so each one asks for the connection here.
    private static function db(): PDO
    {
        return DBConnect::getInstance()->getConnection();
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getText(): string
    {
        return $this->text;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    // Decides how a Note becomes JSON.
    public function jsonSerialize(): array
    {
        return ['id' => $this->id, 'text' => $this->text];
    }

    public static function save(Note $note): Note
    {
        $sth = self::db()->prepare('INSERT INTO Note (text) VALUES (:text)');
        $sth->bindValue('text', $note->getText());
        $sth->execute();
        $note->setId(self::db()->lastInsertId());
        return $note;
    }

    public static function load(): array
    {
        $sth = self::db()->query('SELECT text, id FROM Note ORDER BY id');
        return $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Note(...$fields));
    }

    public static function delete(Note $note): bool
    {
        $sth = self::db()->prepare('DELETE FROM Note WHERE id = :id');
        $sth->bindValue('id', $note->getId());
        $sth->execute();
        return $sth->rowCount() > 0;
    }
}
