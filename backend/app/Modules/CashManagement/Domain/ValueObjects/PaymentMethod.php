<?php
namespace App\Modules\CashManagement\Domain\ValueObjects;

class PaymentMethod
{
    public const CASH = 'Cash';
    public const CARD = 'Card';
    public const TRANSFER = 'Transfer';
    public const QR = 'QR';
    public const MOBILE_PAYMENT = 'MobilePayment';
    public const OTHER = 'Other';

    public function __construct(private string $value)
    {
        if (!in_array($value, [
            self::CASH, self::CARD, self::TRANSFER, self::QR, self::MOBILE_PAYMENT, self::OTHER
        ])) {
            throw new \InvalidArgumentException("Invalid Payment Method: $value");
        }
    }
    public function getValue(): string { return $this->value; }
}
