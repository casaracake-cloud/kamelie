<?php

namespace App\Modules\Inventory\Domain\ValueObjects;

use InvalidArgumentException;

class MovementType
{
    public const INITIAL = 'INITIAL';
    public const PURCHASE_RECEIPT = 'PURCHASE_RECEIPT';
    public const SALE_ISSUE = 'SALE_ISSUE';
    public const PRODUCTION_CONSUMPTION = 'PRODUCTION_CONSUMPTION';
    public const PRODUCTION_OUTPUT = 'PRODUCTION_OUTPUT';
    public const TRANSFER_OUT = 'TRANSFER_OUT';
    public const TRANSFER_IN = 'TRANSFER_IN';
    public const STOCK_ADJUSTMENT = 'STOCK_ADJUSTMENT';
    public const RETURN_FROM_CUSTOMER = 'RETURN_FROM_CUSTOMER';
    public const RETURN_TO_SUPPLIER = 'RETURN_TO_SUPPLIER';
    public const LOSS = 'LOSS';
    public const FOUND = 'FOUND';

    public function __construct(private string $value)
    {
        $validTypes = [
            self::INITIAL, self::PURCHASE_RECEIPT, self::SALE_ISSUE,
            self::PRODUCTION_CONSUMPTION, self::PRODUCTION_OUTPUT,
            self::TRANSFER_OUT, self::TRANSFER_IN, self::STOCK_ADJUSTMENT,
            self::RETURN_FROM_CUSTOMER, self::RETURN_TO_SUPPLIER,
            self::LOSS, self::FOUND
        ];
        if (!in_array($value, $validTypes)) {
            throw new InvalidArgumentException("Invalid movement type: {$value}");
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
