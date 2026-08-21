<?php

$basePath = __DIR__ . '/app/Modules/Purchasing';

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
$poStatusVO = "<?php\nnamespace App\Modules\Purchasing\Domain\ValueObjects;\n\nclass PurchaseOrderStatus\n{\n    public const DRAFT = 'Draft';\n    public const ISSUED = 'Issued';\n    public const PARTIALLY_RECEIVED = 'PartiallyReceived';\n    public const COMPLETED = 'Completed';\n    public const CANCELLED = 'Cancelled';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::DRAFT, self::ISSUED, self::PARTIALLY_RECEIVED, self::COMPLETED, self::CANCELLED])) {\n            throw new \InvalidArgumentException(\"Invalid PO status\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/PurchaseOrderStatus.php", $poStatusVO);

$prStatusVO = "<?php\nnamespace App\Modules\Purchasing\Domain\ValueObjects;\n\nclass PurchaseReceiptStatus\n{\n    public const DRAFT = 'Draft';\n    public const CONFIRMED = 'Confirmed';\n    public const CANCELLED = 'Cancelled';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::DRAFT, self::CONFIRMED, self::CANCELLED])) {\n            throw new \InvalidArgumentException(\"Invalid PR status\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/PurchaseReceiptStatus.php", $prStatusVO);

// ---------------------------------------------------------
// DOMAIN: Events
// ---------------------------------------------------------
$events = [
    'PurchaseOrderCreated', 'PurchaseOrderIssued', 'PurchaseOrderCancelled', 
    'PurchaseOrderPartiallyReceived', 'PurchaseOrderCompleted',
    'PurchaseReceiptCreated', 'PurchaseReceiptConfirmed', 'PurchaseReceiptCancelled'
];
foreach ($events as $evt) {
    // For PurchaseReceiptConfirmed, we need it to hold the receipt ID so the listener can fetch lines
    $evtCode = "<?php\nnamespace App\Modules\Purchasing\Domain\Events;\n\nclass {$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
    file_put_contents("$basePath/Domain/Events/{$evt}.php", $evtCode);
}

// ---------------------------------------------------------
// DOMAIN: Entities
// ---------------------------------------------------------
$poLineCode = "<?php\nnamespace App\Modules\Purchasing\Domain\Entities;\n\nclass PurchaseOrderLine\n{\n    public function __construct(\n        private string \$id,\n        private string \$variantId,\n        private float \$quantityOrdered,\n        private float \$unitPrice,\n        private float \$quantityReceived = 0\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getQuantityOrdered(): float { return \$this->quantityOrdered; }\n    public function getUnitPrice(): float { return \$this->unitPrice; }\n    public function getQuantityReceived(): float { return \$this->quantityReceived; }\n\n    public function receive(float \$qty): void\n    {\n        if (\$this->quantityReceived + \$qty > \$this->quantityOrdered) {\n            throw new \DomainException(\"Cannot receive more than ordered (Over-receipt not allowed)\");\n        }\n        \$this->quantityReceived += \$qty;\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/PurchaseOrderLine.php", $poLineCode);

$poCode = "<?php\nnamespace App\Modules\Purchasing\Domain\Entities;\n\nuse App\Modules\Purchasing\Domain\ValueObjects\PurchaseOrderStatus;\n\nclass PurchaseOrder\n{\n    /** @var PurchaseOrderLine[] */\n    private array \$lines = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$supplierId,\n        private string \$number,\n        private PurchaseOrderStatus \$status,\n        private string \$currency,\n        private float \$totalAmount\n    ) {}\n\n    public function addLine(PurchaseOrderLine \$line): void { \$this->lines[] = \$line; }\n    public function getLines(): array { return \$this->lines; }\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getSupplierId(): string { return \$this->supplierId; }\n    public function getNumber(): string { return \$this->number; }\n    public function getStatus(): PurchaseOrderStatus { return \$this->status; }\n    public function getCurrency(): string { return \$this->currency; }\n    public function getTotalAmount(): float { return \$this->totalAmount; }\n\n    public function issue(): void\n    {\n        if (\$this->status->getValue() !== PurchaseOrderStatus::DRAFT) throw new \DomainException(\"Only draft POs can be issued\");\n        \$this->status = new PurchaseOrderStatus(PurchaseOrderStatus::ISSUED);\n    }\n\n    public function cancel(): void\n    {\n        if (!in_array(\$this->status->getValue(), [PurchaseOrderStatus::DRAFT, PurchaseOrderStatus::ISSUED])) {\n            throw new \DomainException(\"Cannot cancel PO with receipts\");\n        }\n        \$this->status = new PurchaseOrderStatus(PurchaseOrderStatus::CANCELLED);\n    }\n\n    public function applyReceipt(string \$variantId, float \$qty): void\n    {\n        foreach (\$this->lines as \$line) {\n            if (\$line->getVariantId() === \$variantId) {\n                \$line->receive(\$qty);\n                \$this->recalculateStatus();\n                return;\n            }\n        }\n        throw new \DomainException(\"Variant {\$variantId} not found in PO lines\");\n    }\n\n    private function recalculateStatus(): void\n    {\n        \$allFullyReceived = true;\n        foreach (\$this->lines as \$line) {\n            if (\$line->getQuantityReceived() < \$line->getQuantityOrdered()) {\n                \$allFullyReceived = false;\n            }\n        }\n        if (\$allFullyReceived) {\n            \$this->status = new PurchaseOrderStatus(PurchaseOrderStatus::COMPLETED);\n        } else {\n            \$this->status = new PurchaseOrderStatus(PurchaseOrderStatus::PARTIALLY_RECEIVED);\n        }\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/PurchaseOrder.php", $poCode);

$prLineCode = "<?php\nnamespace App\Modules\Purchasing\Domain\Entities;\n\nclass PurchaseReceiptLine\n{\n    public function __construct(\n        private string \$id,\n        private string \$variantId,\n        private float \$quantityReceived\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getVariantId(): string { return \$this->variantId; }\n    public function getQuantityReceived(): float { return \$this->quantityReceived; }\n}\n";
file_put_contents("$basePath/Domain/Entities/PurchaseReceiptLine.php", $prLineCode);

$prCode = "<?php\nnamespace App\Modules\Purchasing\Domain\Entities;\n\nuse App\Modules\Purchasing\Domain\ValueObjects\PurchaseReceiptStatus;\n\nclass PurchaseReceipt\n{\n    /** @var PurchaseReceiptLine[] */\n    private array \$lines = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$purchaseOrderId,\n        private string \$warehouseId,\n        private string \$number,\n        private ?string \$supplierReferenceDoc,\n        private PurchaseReceiptStatus \$status\n    ) {}\n\n    public function addLine(PurchaseReceiptLine \$line): void { \$this->lines[] = \$line; }\n    public function getLines(): array { return \$this->lines; }\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getPurchaseOrderId(): string { return \$this->purchaseOrderId; }\n    public function getWarehouseId(): string { return \$this->warehouseId; }\n    public function getNumber(): string { return \$this->number; }\n    public function getSupplierReferenceDoc(): ?string { return \$this->supplierReferenceDoc; }\n    public function getStatus(): PurchaseReceiptStatus { return \$this->status; }\n\n    public function confirm(): void\n    {\n        if (\$this->status->getValue() !== PurchaseReceiptStatus::DRAFT) {\n            throw new \DomainException(\"Receipt is already confirmed or cancelled\");\n        }\n        \$this->status = new PurchaseReceiptStatus(PurchaseReceiptStatus::CONFIRMED);\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/PurchaseReceipt.php", $prCode);

// ---------------------------------------------------------
// DOMAIN: Repositories
// ---------------------------------------------------------
$poRepoInterface = "<?php\nnamespace App\Modules\Purchasing\Domain\Repositories;\nuse App\Modules\Purchasing\Domain\Entities\PurchaseOrder;\ninterface PurchaseOrderRepositoryInterface {\n    public function save(PurchaseOrder \$po): void;\n    public function findById(string \$id): ?PurchaseOrder;\n    public function nextNumber(string \$companyId): string;\n}\n";
file_put_contents("$basePath/Domain/Repositories/PurchaseOrderRepositoryInterface.php", $poRepoInterface);

$prRepoInterface = "<?php\nnamespace App\Modules\Purchasing\Domain\Repositories;\nuse App\Modules\Purchasing\Domain\Entities\PurchaseReceipt;\ninterface PurchaseReceiptRepositoryInterface {\n    public function save(PurchaseReceipt \$pr): void;\n    public function findById(string \$id): ?PurchaseReceipt;\n    public function nextNumber(string \$companyId): string;\n}\n";
file_put_contents("$basePath/Domain/Repositories/PurchaseReceiptRepositoryInterface.php", $prRepoInterface);

echo "Scaffolding de Domain (Purchasing) completo.\n";
