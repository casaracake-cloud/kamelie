<?php

$basePath = __DIR__ . '/app/Modules/Inventory';

@mkdir("$basePath/Domain/ValueObjects", 0777, true);
@mkdir("$basePath/Domain/Events", 0777, true);
@mkdir("$basePath/Domain/Entities", 0777, true);
@mkdir("$basePath/Domain/Repositories", 0777, true);
@mkdir("$basePath/Application/UseCases", 0777, true);
@mkdir("$basePath/Infrastructure/Models", 0777, true);
@mkdir("$basePath/Infrastructure/Repositories", 0777, true);
@mkdir("$basePath/Presentation/Controllers", 0777, true);
@mkdir("$basePath/Presentation/Requests", 0777, true);

// --- Value Objects ---
$movementTypeVO = "<?php\n\nnamespace App\Modules\Inventory\Domain\ValueObjects;\n\nclass MovementType\n{\n    public const INITIAL = 'INITIAL';\n    public const PURCHASE_RECEIPT = 'PURCHASE_RECEIPT';\n    public const SALE_ISSUE = 'SALE_ISSUE';\n    public const PRODUCTION_CONSUMPTION = 'PRODUCTION_CONSUMPTION';\n    public const PRODUCTION_OUTPUT = 'PRODUCTION_OUTPUT';\n    public const TRANSFER_OUT = 'TRANSFER_OUT';\n    public const TRANSFER_IN = 'TRANSFER_IN';\n    public const STOCK_ADJUSTMENT = 'STOCK_ADJUSTMENT';\n    public const RETURN_FROM_CUSTOMER = 'RETURN_FROM_CUSTOMER';\n    public const RETURN_TO_SUPPLIER = 'RETURN_TO_SUPPLIER';\n    public const LOSS = 'LOSS';\n    public const FOUND = 'FOUND';\n\n    public function __construct(private string \$value)\n    {\n        \$validTypes = [\n            self::INITIAL, self::PURCHASE_RECEIPT, self::SALE_ISSUE,\n            self::PRODUCTION_CONSUMPTION, self::PRODUCTION_OUTPUT,\n            self::TRANSFER_OUT, self::TRANSFER_IN, self::STOCK_ADJUSTMENT,\n            self::RETURN_FROM_CUSTOMER, self::RETURN_TO_SUPPLIER,\n            self::LOSS, self::FOUND\n        ];\n        if (!in_array(\$value, \$validTypes)) {\n            throw new \InvalidArgumentException('Invalid movement type');\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/MovementType.php", $movementTypeVO);

$referenceVO = "<?php\n\nnamespace App\Modules\Inventory\Domain\ValueObjects;\n\nclass ContextReference\n{\n    public function __construct(\n        private string \$type,\n        private string \$id,\n        private string \$number\n    ) {}\n    public function getType(): string { return \$this->type; }\n    public function getId(): string { return \$this->id; }\n    public function getNumber(): string { return \$this->number; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/ContextReference.php", $referenceVO);

$reservationStatusVO = "<?php\n\nnamespace App\Modules\Inventory\Domain\ValueObjects;\n\nclass ReservationStatus\n{\n    public const PENDING = 'Pending';\n    public const CONFIRMED = 'Confirmed';\n    public const RELEASED = 'Released';\n    public const CANCELLED = 'Cancelled';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::PENDING, self::CONFIRMED, self::RELEASED, self::CANCELLED])) {\n            throw new \InvalidArgumentException('Invalid reservation status');\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/ReservationStatus.php", $reservationStatusVO);

// --- Events ---
$events = ['StockReceived', 'StockIssued', 'StockAdjusted', 'StockReserved', 'StockReservationReleased', 'StockTransferred', 'AverageCostRecalculated'];
foreach ($events as $evt) {
    $evtCode = "<?php\n\nnamespace App\Modules\Inventory\Domain\Events;\n\nclass {$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
    file_put_contents("$basePath/Domain/Events/{$evt}.php", $evtCode);
}

// --- Aggregate Roots ---
$smCode = "<?php\n\nnamespace App\Modules\Inventory\Domain\Entities;\n\nuse App\Modules\Inventory\Domain\ValueObjects\\MovementType;\nuse App\Modules\Inventory\Domain\ValueObjects\\ContextReference;\n\n// KARDEX (Immutable)\nclass StockMovement\n{\n    public function __construct(\n        private string \$id,\n        private string \$warehouseId,\n        private string \$variantId,\n        private MovementType \$type,\n        private float \$quantity,\n        private float \$unitCost,\n        private ?ContextReference \$reference,\n        private ?string \$transferId = null\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getWarehouseId(): string { return \$this->warehouseId; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getType(): MovementType { return \$this->type; }\n    public function getQuantity(): float { return \$this->quantity; }\n    public function getUnitCost(): float { return \$this->unitCost; }\n    public function getReference(): ?ContextReference { return \$this->reference; }\n    public function getTransferId(): ?string { return \$this->transferId; }\n}\n";
file_put_contents("$basePath/Domain/Entities/StockMovement.php", $smCode);

$slCode = "<?php\n\nnamespace App\Modules\Inventory\Domain\Entities;\n\nclass StockLevel\n{\n    public function __construct(\n        private string \$id,\n        private string \$warehouseId,\n        private string \$variantId,\n        private float \$quantityOnHand,\n        private float \$quantityReserved,\n        private float \$averageUnitCost\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getWarehouseId(): string { return \$this->warehouseId; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getQuantityOnHand(): float { return \$this->quantityOnHand; }\n    public function getQuantityReserved(): float { return \$this->quantityReserved; }\n    public function getAvailableQuantity(): float { return \$this->quantityOnHand - \$this->quantityReserved; }\n    public function getAverageUnitCost(): float { return \$this->averageUnitCost; }\n\n    public function receive(float \$quantity, float \$newUnitCost): void\n    {\n        if (\$quantity <= 0) throw new \InvalidArgumentException('Quantity must be positive for receipt');\n        \n        // Calculate weighted average cost\n        \$totalCurrentValue = \$this->quantityOnHand * \$this->averageUnitCost;\n        \$totalNewValue = \$quantity * \$newUnitCost;\n        \$newTotalQuantity = \$this->quantityOnHand + \$quantity;\n        \n        \$this->averageUnitCost = (\$totalCurrentValue + \$totalNewValue) / \$newTotalQuantity;\n        \$this->quantityOnHand += \$quantity;\n    }\n\n    public function issue(float \$quantity): void\n    {\n        if (\$quantity <= 0) throw new \InvalidArgumentException('Quantity must be positive for issue');\n        if (\$this->getAvailableQuantity() < \$quantity) {\n            throw new \DomainException('Insufficient available stock (Negative stock not allowed)');\n        }\n        \$this->quantityOnHand -= \$quantity;\n    }\n\n    public function reserve(float \$quantity): void\n    {\n        if (\$quantity <= 0) throw new \InvalidArgumentException('Quantity must be positive for reservation');\n        if (\$this->getAvailableQuantity() < \$quantity) {\n            throw new \DomainException('Insufficient available stock to reserve');\n        }\n        \$this->quantityReserved += \$quantity;\n    }\n\n    public function releaseReservation(float \$quantity): void\n    {\n        if (\$this->quantityReserved < \$quantity) {\n            throw new \DomainException('Cannot release more than reserved');\n        }\n        \$this->quantityReserved -= \$quantity;\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/StockLevel.php", $slCode);

$srCode = "<?php\n\nnamespace App\Modules\Inventory\Domain\Entities;\n\nuse App\Modules\Inventory\Domain\ValueObjects\\ReservationStatus;\nuse App\Modules\Inventory\Domain\ValueObjects\\ContextReference;\n\nclass StockReservation\n{\n    public function __construct(\n        private string \$id,\n        private string \$warehouseId,\n        private string \$variantId,\n        private float \$quantity,\n        private ContextReference \$reference,\n        private ReservationStatus \$status\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getWarehouseId(): string { return \$this->warehouseId; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getQuantity(): float { return \$this->quantity; }\n    public function getReference(): ContextReference { return \$this->reference; }\n    public function getStatus(): ReservationStatus { return \$this->status; }\n\n    public function confirm(): void { \$this->status = new ReservationStatus(ReservationStatus::CONFIRMED); }\n    public function release(): void { \$this->status = new ReservationStatus(ReservationStatus::RELEASED); }\n    public function cancel(): void { \$this->status = new ReservationStatus(ReservationStatus::CANCELLED); }\n}\n";
file_put_contents("$basePath/Domain/Entities/StockReservation.php", $srCode);

// --- Repository Interfaces ---
$repos = [
    'StockMovement' => "public function save(StockMovement \$entity): void;\n    public function findByWarehouseAndVariant(string \$warehouseId, string \$variantId): array;",
    'StockLevel' => "public function save(StockLevel \$entity): void;\n    public function findOrCreate(string \$warehouseId, string \$variantId): StockLevel;",
    'StockReservation' => "public function save(StockReservation \$entity): void;\n    public function findById(string \$id): ?StockReservation;"
];
foreach (\$repos as \$name => \$methods) {
    \$repoCode = "<?php\n\nnamespace App\Modules\Inventory\Domain\Repositories;\n\nuse App\Modules\Inventory\Domain\Entities\\{\$name};\n\ninterface {\$name}RepositoryInterface\n{\n    \$methods\n}\n";
    file_put_contents("\$basePath/Domain/Repositories/{\$name}RepositoryInterface.php", \$repoCode);
}

echo "Scaffolding de Domain (Inventory) completo.\n";
