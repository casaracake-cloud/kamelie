<?php
namespace App\Modules\CustomerRelationship\Domain\Entities;
class CustomerTag {
    public function __construct(
        private string $id, private string $profileId, private string $tagName
    ) {}
    public function getId(): string { return $this->id; }
    public function getProfileId(): string { return $this->profileId; }
    public function getTagName(): string { return $this->tagName; }
}
