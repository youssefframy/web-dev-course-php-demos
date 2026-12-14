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
        private int $applicationCount = 0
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
            'applicationCount' => $this->applicationCount,
        ];
    }

    // One listing, or null if there is no listing with that id.
    public static function get(Listing $listing): ?Listing
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = <<<'SQL'
            SELECT jobTitle, company, location, description, requirements, companyImage, postDate, wageIndication,
                   id,
                   (SELECT COUNT(*) FROM Application WHERE Application.listingId = Listing.id) AS applicationCount
            FROM Listing
            WHERE id = :id
            SQL;
        $sth = self::$db->prepare($sql);
        $sth->bindValue('id', $listing->getId());
        $sth->execute();
        $found = $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Listing(...$fields));
        return $found[0] ?? null;
    }

    // Every listing, newest first.
    public static function getAll(): array
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = <<<'SQL'
            SELECT jobTitle, company, location, description, requirements, companyImage, postDate, wageIndication,
                   id,
                   (SELECT COUNT(*) FROM Application WHERE Application.listingId = Listing.id) AS applicationCount
            FROM Listing
            ORDER BY postDate DESC, id DESC
            SQL;
        $sth = self::$db->prepare($sql);
        $sth->execute();
        return $sth->fetchAll(PDO::FETCH_FUNC, fn(...$fields) => new Listing(...$fields));
    }

    public static function save(Listing $listing): Listing
    {
        self::$db = DBConnect::getInstance()->getConnection();
        $sql = 'INSERT INTO Listing(jobTitle, company, location, description, requirements, companyImage, wageIndication)
                VALUES (:jobTitle, :company, :location, :description, :requirements, :companyImage, :wageIndication)';
        $sth = self::$db->prepare($sql);
        $sth->bindValue('jobTitle', $listing->jobTitle);
        $sth->bindValue('company', $listing->company);
        $sth->bindValue('location', $listing->location);
        $sth->bindValue('description', $listing->description);
        $sth->bindValue('requirements', $listing->requirements);
        $sth->bindValue('companyImage', $listing->companyImage);
        $sth->bindValue('wageIndication', $listing->wageIndication);
        $sth->execute();
        $listing->setId((int) self::$db->lastInsertId());
        return $listing;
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
