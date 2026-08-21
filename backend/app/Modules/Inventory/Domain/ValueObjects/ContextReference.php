<?php

namespace App\Modules\Inventory\Domain\ValueObjects;

use InvalidArgumentException;

class ContextReference
{
    public function __construct(
        private string $type,
        private string $id,
        private string $number
    ) {
        if (empty(trim($type)) || empty(trim($id)) || empty(trim($number))) {
            throw new InvalidArgumentException("Context reference parts cannot be empty");
        }
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getNumber(): string
    {
        return $this->number;
    }
}
