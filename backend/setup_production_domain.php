<?php

$basePath = __DIR__ . '/app/Modules/Production';

$dirs = [
    "$basePath/Domain/ValueObjects",
    "$basePath/Domain/Events",
    "$basePath/Domain/Entities",
    "$basePath/Domain/Repositories",
    "$basePath/Application/UseCases",
    "$basePath/Infrastructure/Models",
    "$basePath/Infrastructure/Repositories",
    "$basePath/Presentation/Controllers"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ---------------------------------------------------------
// DOMAIN: Value Objects
// ---------------------------------------------------------
$bomStatusVO = "<?php\nnamespace App\Modules\Production\Domain\ValueObjects;\n\nclass BomStatus\n{\n    public const DRAFT = 'Draft';\n    public const ACTIVE = 'Active';\n    public const ARCHIVED = 'Archived';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::DRAFT, self::ACTIVE, self::ARCHIVED])) {\n            throw new \InvalidArgumentException(\"Invalid BoM status\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/BomStatus.php", $bomStatusVO);

$moStatusVO = "<?php\nnamespace App\Modules\Production\Domain\ValueObjects;\n\nclass ManufacturingOrderStatus\n{\n    public const DRAFT = 'Draft';\n    public const CONFIRMED = 'Confirmed';\n    public const IN_PROGRESS = 'InProgress';\n    public const DONE = 'Done';\n    public const CANCELLED = 'Cancelled';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [\n            self::DRAFT, self::CONFIRMED, self::IN_PROGRESS, self::DONE, self::CANCELLED\n        ])) {\n            throw new \InvalidArgumentException(\"Invalid MO status: \$value\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/ManufacturingOrderStatus.php", $moStatusVO);

// ---------------------------------------------------------
// DOMAIN: Events
// ---------------------------------------------------------
$events = [
    'BillOfMaterialsCreated', 'BillOfMaterialsActivated', 'BillOfMaterialsArchived',
    'ManufacturingOrderCreated', 'ManufacturingOrderConfirmed', 'ManufacturingOrderStarted',
    'ManufacturingOrderCompleted', 'ManufacturingOrderCancelled'
];
foreach ($events as $evt) {
    $evtCode = "<?php\nnamespace App\Modules\Production\Domain\Events;\n\nclass {$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
    file_put_contents("$basePath/Domain/Events/{$evt}.php", $evtCode);
}

// ---------------------------------------------------------
// DOMAIN: Entities
// ---------------------------------------------------------
$bomComponentCode = "<?php\nnamespace App\Modules\Production\Domain\Entities;\n\nclass BomComponent\n{\n    public function __construct(\n        private string \$id,\n        private string \$bomId,\n        private string \$productId,\n        private float \$quantity\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getBomId(): string { return \$this->bomId; }\n    public function getProductId(): string { return \$this->productId; }\n    public function getQuantity(): float { return \$this->quantity; }\n}\n";
file_put_contents("$basePath/Domain/Entities/BomComponent.php", $bomComponentCode);

$bomCode = "<?php\nnamespace App\Modules\Production\Domain\Entities;\n\nuse App\Modules\Production\Domain\ValueObjects\BomStatus;\nuse DomainException;\n\nclass BillOfMaterials\n{\n    /** @var BomComponent[] */\n    private array \$components = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$productId,\n        private string \$reference,\n        private int \$version,\n        private float \$baseQuantity,\n        private BomStatus \$status\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getProductId(): string { return \$this->productId; }\n    public function getReference(): string { return \$this->reference; }\n    public function getVersion(): int { return \$this->version; }\n    public function getBaseQuantity(): float { return \$this->baseQuantity; }\n    public function getStatus(): BomStatus { return \$this->status; }\n    public function getComponents(): array { return \$this->components; }\n\n    public function loadComponents(array \$components): void\n    {\n        \$this->components = \$components;\n    }\n\n    public function addComponent(BomComponent \$component): void\n    {\n        \$this->components[] = \$component;\n    }\n\n    public function activate(): void\n    {\n        \$this->status = new BomStatus(BomStatus::ACTIVE);\n    }\n\n    public function archive(): void\n    {\n        \$this->status = new BomStatus(BomStatus::ARCHIVED);\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/BillOfMaterials.php", $bomCode);

$moComponentCode = "<?php\nnamespace App\Modules\Production\Domain\Entities;\n\nclass ManufacturingOrderComponent\n{\n    public function __construct(\n        private string \$id,\n        private string \$manufacturingOrderId,\n        private string \$productId,\n        private float \$quantityRequired,\n        private float \$quantityConsumed,\n        private ?string \$reservationId\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getManufacturingOrderId(): string { return \$this->manufacturingOrderId; }\n    public function getProductId(): string { return \$this->productId; }\n    public function getQuantityRequired(): float { return \$this->quantityRequired; }\n    public function getQuantityConsumed(): float { return \$this->quantityConsumed; }\n    public function getReservationId(): ?string { return \$this->reservationId; }\n\n    public function setReservationId(string \$reservationId): void\n    {\n        \$this->reservationId = \$reservationId;\n    }\n\n    public function consume(float \$quantity): void\n    {\n        \$this->quantityConsumed = \$quantity;\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/ManufacturingOrderComponent.php", $moComponentCode);

$moCode = "<?php\nnamespace App\Modules\Production\Domain\Entities;\n\nuse App\Modules\Production\Domain\ValueObjects\ManufacturingOrderStatus;\nuse DateTimeImmutable;\nuse DomainException;\n\nclass ManufacturingOrder\n{\n    /** @var ManufacturingOrderComponent[] */\n    private array \$components = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$bomId,\n        private string \$productId,\n        private int \$bomVersion,\n        private float \$plannedQuantity,\n        private float \$actualQuantity,\n        private float \$scrapQuantity,\n        private DateTimeImmutable \$scheduledDate,\n        private ManufacturingOrderStatus \$status,\n        private ?string \$notes\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getBomId(): string { return \$this->bomId; }\n    public function getProductId(): string { return \$this->productId; }\n    public function getBomVersion(): int { return \$this->bomVersion; }\n    public function getPlannedQuantity(): float { return \$this->plannedQuantity; }\n    public function getActualQuantity(): float { return \$this->actualQuantity; }\n    public function getScrapQuantity(): float { return \$this->scrapQuantity; }\n    public function getScheduledDate(): DateTimeImmutable { return \$this->scheduledDate; }\n    public function getStatus(): ManufacturingOrderStatus { return \$this->status; }\n    public function getNotes(): ?string { return \$this->notes; }\n    public function getComponents(): array { return \$this->components; }\n\n    public function loadComponents(array \$components): void\n    {\n        \$this->components = \$components;\n    }\n\n    public function addComponent(ManufacturingOrderComponent \$component): void\n    {\n        \$this->components[] = \$component;\n    }\n\n    public function confirm(): void\n    {\n        if (\$this->status->getValue() !== ManufacturingOrderStatus::DRAFT) {\n            throw new DomainException(\"Only draft MOs can be confirmed.\");\n        }\n        \$this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::CONFIRMED);\n    }\n\n    public function start(): void\n    {\n        if (\$this->status->getValue() !== ManufacturingOrderStatus::CONFIRMED) {\n            throw new DomainException(\"Only confirmed MOs can be started.\");\n        }\n        \$this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::IN_PROGRESS);\n    }\n\n    public function complete(float \$actualQuantity, float \$scrapQuantity): void\n    {\n        if (\$this->status->getValue() !== ManufacturingOrderStatus::IN_PROGRESS) {\n            throw new DomainException(\"Only in-progress MOs can be completed.\");\n        }\n        \$this->actualQuantity = \$actualQuantity;\n        \$this->scrapQuantity = \$scrapQuantity;\n        \$this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::DONE);\n    }\n\n    public function cancel(): void\n    {\n        if (in_array(\$this->status->getValue(), [ManufacturingOrderStatus::DONE, ManufacturingOrderStatus::CANCELLED])) {\n            throw new DomainException(\"Cannot cancel a completed or already cancelled MO.\");\n        }\n        \$this->status = new ManufacturingOrderStatus(ManufacturingOrderStatus::CANCELLED);\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/ManufacturingOrder.php", $moCode);

// ---------------------------------------------------------
// DOMAIN: Repositories Interfaces
// ---------------------------------------------------------
$bomRepoInterface = "<?php\nnamespace App\Modules\Production\Domain\Repositories;\nuse App\Modules\Production\Domain\Entities\BillOfMaterials;\ninterface BillOfMaterialsRepositoryInterface {\n    public function save(BillOfMaterials \$bom): void;\n    public function findById(string \$id): ?BillOfMaterials;\n    public function getActiveVersion(string \$productId): ?BillOfMaterials;\n    public function deactivateOtherVersions(string \$productId, string \$excludeBomId): void;\n}\n";
file_put_contents("$basePath/Domain/Repositories/BillOfMaterialsRepositoryInterface.php", $bomRepoInterface);

$moRepoInterface = "<?php\nnamespace App\Modules\Production\Domain\Repositories;\nuse App\Modules\Production\Domain\Entities\ManufacturingOrder;\ninterface ManufacturingOrderRepositoryInterface {\n    public function save(ManufacturingOrder \$mo): void;\n    public function findById(string \$id): ?ManufacturingOrder;\n}\n";
file_put_contents("$basePath/Domain/Repositories/ManufacturingOrderRepositoryInterface.php", $moRepoInterface);

echo "Scaffolding de Domain (Production) completo.\n";
