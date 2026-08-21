<?php
namespace App\Modules\CustomerRelationship\Domain\Entities;
class CustomerImportantDate {
    public function __construct(
        private string $id, private string $profileId, private \DateTimeImmutable $date, private string $description
    ) {}
    public function getId(): string { return $this->id; }
    public function getProfileId(): string { return $this->profileId; }
    public function getDate(): \DateTimeImmutable { return $this->date; }
    public function getDescription(): string { return $this->description; }
}
