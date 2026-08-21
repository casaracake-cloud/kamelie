<?php

namespace App\Modules\Catalog\Domain\Entities;

use App\Modules\Catalog\Domain\ValueObjects\VariantName;
use App\Modules\Catalog\Domain\Events\VariantCreated;

class Variant
{
    private string $id;
    private VariantName $name;
    private string $productId;
    private string $sku;
    private array $domainEvents = [];

    public function __construct(string $id, VariantName $name, string $productId, string $sku)
    {
        $this->id = $id;
        $this->name = $name;
        $this->productId = $productId;
        $this->sku = $sku;
    }

    public static function create(string $id, VariantName $name, string $productId, string $sku): self
    {
        $entity = new self($id, $name, $productId, $sku);
        $entity->recordDomainEvent(new VariantCreated($id, $name->getValue(), $productId, $sku));
        return $entity;
    }

    public function getId(): string { return $this->id; }
    public function getName(): VariantName { return $this->name; }
    public function getProductId(): string { return $this->productId; }
    public function getSku(): string { return $this->sku; }

    public function updateName(VariantName $newName): void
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
