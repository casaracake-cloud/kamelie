<?php
namespace App\Modules\CustomerRelationship\Domain\Entities;
class CustomerNote {
    public function __construct(
        private string $id, private string $profileId, private string $note
    ) {}
    public function getId(): string { return $this->id; }
    public function getProfileId(): string { return $this->profileId; }
    public function getNote(): string { return $this->note; }
}
