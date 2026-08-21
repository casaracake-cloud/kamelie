<?php

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Catalog\Domain\ValueObjects\ProductName;
use App\Modules\Catalog\Domain\Events\ProductCreated;

class Product
{
    private string $id;
    private ProductName $name;
    private string $companyId;
    private string $categoryId;
    private string $brandId;
    private string $baseUnitId;
    private string $type;
    private array $domainEvents = [];

    public function __construct(string $id, ProductName $name, string $companyId, string $categoryId, string $brandId, string $baseUnitId, string $type)
    {
        $this->id = $id;
        $this->name = $name;
        $this->companyId = $companyId;
        $this->categoryId = $categoryId;
        $this->brandId = $brandId;
        $this->baseUnitId = $baseUnitId;
        $this->type = $type;
    }

    public static function create(string $id, ProductName $name, string $companyId, string $categoryId, string $brandId, string $baseUnitId, string $type): self
    {
        $entity = new self($id, $name, $companyId, $categoryId, $brandId, $baseUnitId, $type);
        $entity->recordDomainEvent(new ProductCreated($id, $name->getValue(), $companyId, $categoryId, $brandId, $baseUnitId, $type));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): ProductName { return $this->name; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getCategoryId(): string { return $this->categoryId; }
    public function getBrandId(): string { return $this->brandId; }
    public function getBaseUnitId(): string { return $this->baseUnitId; }
    public function getType(): string { return $this->type; }

    public function updateName(ProductName $newName): void
    {
        $this->name = $newName;
    }

    public function pullDomainEvents(): array
    {
        $events = $this->domainEvents;
        $this->domainEvents = [];
        return $events;
    }

    private function recordDomainEvent(object $event): void
    {
        $this->domainEvents[] = $event;
    }
}
