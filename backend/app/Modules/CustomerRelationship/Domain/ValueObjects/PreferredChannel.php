<?php
namespace App\Modules\CustomerRelationship\Domain\ValueObjects;

class PreferredChannel
{
    public const PHYSICAL_STORE = 'PhysicalStore';
    public const WHATSAPP = 'WhatsApp';
    public const WEB = 'Web';
    public const DELIVERY = 'Delivery';
    public const MARKETPLACE = 'Marketplace';

    public function __construct(private string $value)
    {
        if (!in_array($value, [
            self::PHYSICAL_STORE, self::WHATSAPP, self::WEB, self::DELIVERY, self::MARKETPLACE
        ])) {
            throw new \InvalidArgumentException("Invalid Channel: $value");
        }
    }
    public function getValue(): string { return $this->value; }
}
