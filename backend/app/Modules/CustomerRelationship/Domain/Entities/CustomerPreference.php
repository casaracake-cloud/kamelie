<?php
namespace App\Modules\CustomerRelationship\Domain\Entities;
class CustomerPreference {
    public function __construct(
        private string $id, private string $profileId, private string $type, private string $value
    ) {}
    public function getId(): string { return $this->id; }
    public function getProfileId(): string { return $this->profileId; }
    public function getType(): string { return $this->type; }
    public function getValue(): string { return $this->value; }
}
