<?php
namespace App\Modules\CashManagement\Domain\ValueObjects;

class MovementType
{
    public const SALE_INCOME = 'SaleIncome';
    public const PURCHASE_EXPENSE = 'PurchaseExpense';
    public const MANUAL_INCOME = 'ManualIncome';
    public const MANUAL_EXPENSE = 'ManualExpense';
    public const ADJUSTMENT = 'Adjustment';
    public const OPENING = 'Opening';
    public const CLOSING = 'Closing';

    public function __construct(private string $value)
    {
        // Las primeras ventas del POS usaban nombres cortos como "income".
        // Se normalizan para que sesiones antiguas sigan pudiendo cerrarse.
        $legacyValues = [
            'income' => self::MANUAL_INCOME,
            'expense' => self::MANUAL_EXPENSE,
            'sale_income' => self::SALE_INCOME,
            'purchase_expense' => self::PURCHASE_EXPENSE,
            'manual_income' => self::MANUAL_INCOME,
            'manual_expense' => self::MANUAL_EXPENSE,
            'adjustment' => self::ADJUSTMENT,
            'opening' => self::OPENING,
            'closing' => self::CLOSING,
        ];

        $normalized = strtolower(trim($value));
        $this->value = $legacyValues[$normalized] ?? $value;

        if (!in_array($this->value, [
            self::SALE_INCOME, self::PURCHASE_EXPENSE, self::MANUAL_INCOME,
            self::MANUAL_EXPENSE, self::ADJUSTMENT, self::OPENING, self::CLOSING
        ])) {
            throw new \InvalidArgumentException("Invalid Movement type: $value");
        }
    }
    public function getValue(): string { return $this->value; }
}
