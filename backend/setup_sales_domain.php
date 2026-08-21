<?php

$basePath = __DIR__ . '/app/Modules/Sales';

$dirs = [
    "$basePath/Domain/ValueObjects",
    "$basePath/Domain/Events",
    "$basePath/Domain/Entities",
    "$basePath/Domain/Repositories",
    "$basePath/Application/UseCases",
    "$basePath/Application/Listeners",
    "$basePath/Infrastructure/Models",
    "$basePath/Infrastructure/Repositories",
    "$basePath/Presentation/Controllers",
    "$basePath/Presentation/Requests"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ---------------------------------------------------------
// DOMAIN: Value Objects
// ---------------------------------------------------------
$soStatusVO = "<?php\nnamespace App\Modules\Sales\Domain\ValueObjects;\n\nclass SalesOrderStatus\n{\n    public const DRAFT = 'Draft';\n    public const CONFIRMED = 'Confirmed';\n    public const PARTIALLY_SHIPPED = 'PartiallyShipped';\n    public const SHIPPED = 'Shipped';\n    public const CANCELLED = 'Cancelled';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::DRAFT, self::CONFIRMED, self::PARTIALLY_SHIPPED, self::SHIPPED, self::CANCELLED])) {\n            throw new \InvalidArgumentException(\"Invalid SO status\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/SalesOrderStatus.php", $soStatusVO);

$shStatusVO = "<?php\nnamespace App\Modules\Sales\Domain\ValueObjects;\n\nclass SalesShipmentStatus\n{\n    public const DRAFT = 'Draft';\n    public const CONFIRMED = 'Confirmed';\n    public const CANCELLED = 'Cancelled';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::DRAFT, self::CONFIRMED, self::CANCELLED])) {\n            throw new \InvalidArgumentException(\"Invalid Shipment status\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/SalesShipmentStatus.php", $shStatusVO);

// ---------------------------------------------------------
// DOMAIN: Events
// ---------------------------------------------------------
$events = [
    'SalesOrderCreated', 'SalesOrderConfirmed', 'SalesOrderCancelled', 
    'SalesOrderPartiallyShipped', 'SalesOrderCompleted',
    'SalesShipmentCreated', 'SalesShipmentConfirmed', 'SalesShipmentCancelled'
];
foreach ($events as $evt) {
    $evtCode = "<?php\nnamespace App\Modules\Sales\Domain\Events;\n\nclass {$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
    file_put_contents("$basePath/Domain/Events/{$evt}.php", $evtCode);
}

// ---------------------------------------------------------
// DOMAIN: Entities
// ---------------------------------------------------------
$soLineCode = "<?php\nnamespace App\Modules\Sales\Domain\Entities;\n\nclass SalesOrderLine\n{\n    public function __construct(\n        private string \$id,\n        private string \$variantId,\n        private float \$quantityOrdered,\n        private float \$unitPrice,\n        private float \$quantityShipped = 0\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getQuantityOrdered(): float { return \$this->quantityOrdered; }\n    public function getUnitPrice(): float { return \$this->unitPrice; }\n    public function getQuantityShipped(): float { return \$this->quantityShipped; }\n\n    public function ship(float \$qty): void\n    {\n        if (\$this->quantityShipped + \$qty > \$this->quantityOrdered) {\n            throw new \DomainException(\"Cannot ship more than ordered\");\n        }\n        \$this->quantityShipped += \$qty;\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/SalesOrderLine.php", $soLineCode);

$soCode = "<?php\nnamespace App\Modules\Sales\Domain\Entities;\n\nuse App\Modules\Sales\Domain\ValueObjects\SalesOrderStatus;\n\nclass SalesOrder\n{\n    /** @var SalesOrderLine[] */\n    private array \$lines = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$customerId,\n        private string \$number,\n        private SalesOrderStatus \$status,\n        private string \$currency,\n        private float \$totalAmount\n    ) {}\n\n    public function addLine(SalesOrderLine \$line): void { \$this->lines[] = \$line; }\n    public function getLines(): array { return \$this->lines; }\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getCustomerId(): string { return \$this->customerId; }\n    public function getNumber(): string { return \$this->number; }\n    public function getStatus(): SalesOrderStatus { return \$this->status; }\n    public function getCurrency(): string { return \$this->currency; }\n    public function getTotalAmount(): float { return \$this->totalAmount; }\n\n    public function confirm(): void\n    {\n        if (\$this->status->getValue() !== SalesOrderStatus::DRAFT) throw new \DomainException(\"Only draft SOs can be confirmed\");\n        \$this->status = new SalesOrderStatus(SalesOrderStatus::CONFIRMED);\n    }\n\n    public function cancel(): void\n    {\n        if (!in_array(\$this->status->getValue(), [SalesOrderStatus::DRAFT, SalesOrderStatus::CONFIRMED])) {\n            throw new \DomainException(\"Cannot cancel SO with shipments\");\n        }\n        \$this->status = new SalesOrderStatus(SalesOrderStatus::CANCELLED);\n    }\n\n    public function applyShipment(string \$variantId, float \$qty): void\n    {\n        foreach (\$this->lines as \$line) {\n            if (\$line->getVariantId() === \$variantId) {\n                \$line->ship(\$qty);\n                \$this->recalculateStatus();\n                return;\n            }\n        }\n        throw new \DomainException(\"Variant {\$variantId} not found in SO lines\");\n    }\n\n    private function recalculateStatus(): void\n    {\n        \$allFullyShipped = true;\n        foreach (\$this->lines as \$line) {\n            if (\$line->getQuantityShipped() < \$line->getQuantityOrdered()) {\n                \$allFullyShipped = false;\n            }\n        }\n        if (\$allFullyShipped) {\n            \$this->status = new SalesOrderStatus(SalesOrderStatus::SHIPPED);\n        } else {\n            \$this->status = new SalesOrderStatus(SalesOrderStatus::PARTIALLY_SHIPPED);\n        }\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/SalesOrder.php", $soCode);

$shLineCode = "<?php\nnamespace App\Modules\Sales\Domain\Entities;\n\nclass SalesShipmentLine\n{\n    public function __construct(\n        private string \$id,\n        private string \$variantId,\n        private float \$quantityShipped\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getQuantityShipped(): float { return \$this->quantityShipped; }\n}\n";
file_put_contents("$basePath/Domain/Entities/SalesShipmentLine.php", $shLineCode);

$shCode = "<?php\nnamespace App\Modules\Sales\Domain\Entities;\n\nuse App\Modules\Sales\Domain\ValueObjects\SalesShipmentStatus;\n\nclass SalesShipment\n{\n    /** @var SalesShipmentLine[] */\n    private array \$lines = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$salesOrderId,\n        private string \$warehouseId,\n        private string \$number,\n        private SalesShipmentStatus \$status\n    ) {}\n\n    public function addLine(SalesShipmentLine \$line): void { \$this->lines[] = \$line; }\n    public function getLines(): array { return \$this->lines; }\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getSalesOrderId(): string { return \$this->salesOrderId; }\n    public function getWarehouseId(): string { return \$this->warehouseId; }\n    public function getNumber(): string { return \$this->number; }\n    public function getStatus(): SalesShipmentStatus { return \$this->status; }\n\n    public function confirm(): void\n    {\n        if (\$this->status->getValue() !== SalesShipmentStatus::DRAFT) {\n            throw new \DomainException(\"Shipment is already confirmed or cancelled\");\n        }\n        \$this->status = new SalesShipmentStatus(SalesShipmentStatus::CONFIRMED);\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/SalesShipment.php", $shCode);

// ---------------------------------------------------------
// DOMAIN: Repositories
// ---------------------------------------------------------
$soRepoInterface = "<?php\nnamespace App\Modules\Sales\Domain\Repositories;\nuse App\Modules\Sales\Domain\Entities\SalesOrder;\ninterface SalesOrderRepositoryInterface {\n    public function save(SalesOrder \$so): void;\n    public function findById(string \$id): ?SalesOrder;\n    public function nextNumber(string \$companyId): string;\n}\n";
file_put_contents("$basePath/Domain/Repositories/SalesOrderRepositoryInterface.php", $soRepoInterface);

$shRepoInterface = "<?php\nnamespace App\Modules\Sales\Domain\Repositories;\nuse App\Modules\Sales\Domain\Entities\SalesShipment;\ninterface SalesShipmentRepositoryInterface {\n    public function save(SalesShipment \$sh): void;\n    public function findById(string \$id): ?SalesShipment;\n    public function nextNumber(string \$companyId): string;\n}\n";
file_put_contents("$basePath/Domain/Repositories/SalesShipmentRepositoryInterface.php", $shRepoInterface);

echo "Scaffolding de Domain (Sales) completo.\n";
