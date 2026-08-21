<?php

$basePath = __DIR__ . '/app/Modules/CashManagement';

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
$sessionStatusVO = "<?php\nnamespace App\Modules\CashManagement\Domain\ValueObjects;\n\nclass CashSessionStatus\n{\n    public const OPEN = 'Open';\n    public const CLOSED = 'Closed';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::OPEN, self::CLOSED])) {\n            throw new \InvalidArgumentException(\"Invalid Session status\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/CashSessionStatus.php", $sessionStatusVO);

$movementTypeVO = "<?php\nnamespace App\Modules\CashManagement\Domain\ValueObjects;\n\nclass MovementType\n{\n    public const SALE_INCOME = 'SaleIncome';\n    public const PURCHASE_EXPENSE = 'PurchaseExpense';\n    public const MANUAL_INCOME = 'ManualIncome';\n    public const MANUAL_EXPENSE = 'ManualExpense';\n    public const ADJUSTMENT = 'Adjustment';\n    public const OPENING = 'Opening';\n    public const CLOSING = 'Closing';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [\n            self::SALE_INCOME, self::PURCHASE_EXPENSE, self::MANUAL_INCOME,\n            self::MANUAL_EXPENSE, self::ADJUSTMENT, self::OPENING, self::CLOSING\n        ])) {\n            throw new \InvalidArgumentException(\"Invalid Movement type: \$value\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/MovementType.php", $movementTypeVO);

$paymentMethodVO = "<?php\nnamespace App\Modules\CashManagement\Domain\ValueObjects;\n\nclass PaymentMethod\n{\n    public const CASH = 'Cash';\n    public const CARD = 'Card';\n    public const TRANSFER = 'Transfer';\n    public const QR = 'QR';\n    public const MOBILE_PAYMENT = 'MobilePayment';\n    public const OTHER = 'Other';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [\n            self::CASH, self::CARD, self::TRANSFER, self::QR, self::MOBILE_PAYMENT, self::OTHER\n        ])) {\n            throw new \InvalidArgumentException(\"Invalid Payment Method: \$value\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/PaymentMethod.php", $paymentMethodVO);

// ---------------------------------------------------------
// DOMAIN: Events
// ---------------------------------------------------------
$events = [
    'CashSessionOpened', 'CashSessionClosed', 'CashIncomeRegistered', 
    'CashExpenseRegistered', 'CashAdjustmentRegistered', 'CashCountPerformed',
    'CashReconciliationCompleted'
];
foreach ($events as $evt) {
    $evtCode = "<?php\nnamespace App\Modules\CashManagement\Domain\Events;\n\nclass {$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
    file_put_contents("$basePath/Domain/Events/{$evt}.php", $evtCode);
}

// ---------------------------------------------------------
// DOMAIN: Entities
// ---------------------------------------------------------
$cashMovementCode = "<?php\nnamespace App\Modules\CashManagement\Domain\Entities;\n\nuse App\Modules\CashManagement\Domain\ValueObjects\MovementType;\nuse App\Modules\CashManagement\Domain\ValueObjects\PaymentMethod;\nuse DateTimeImmutable;\n\nclass CashMovement\n{\n    public function __construct(\n        private string \$id,\n        private string \$cashSessionId,\n        private MovementType \$movementType,\n        private float \$amount,\n        private PaymentMethod \$paymentMethod,\n        private ?string \$referenceType,\n        private ?string \$referenceId,\n        private ?string \$referenceNumber,\n        private ?string \$notes,\n        private string \$createdBy,\n        private ?DateTimeImmutable \$createdAt = null\n    ) {\n        \$this->createdAt = \$createdAt ?? new DateTimeImmutable();\n    }\n\n    public function getId(): string { return \$this->id; }\n    public function getCashSessionId(): string { return \$this->cashSessionId; }\n    public function getMovementType(): MovementType { return \$this->movementType; }\n    public function getAmount(): float { return \$this->amount; }\n    public function getPaymentMethod(): PaymentMethod { return \$this->paymentMethod; }\n    public function getReferenceType(): ?string { return \$this->referenceType; }\n    public function getReferenceId(): ?string { return \$this->referenceId; }\n    public function getReferenceNumber(): ?string { return \$this->referenceNumber; }\n    public function getNotes(): ?string { return \$this->notes; }\n    public function getCreatedBy(): string { return \$this->createdBy; }\n    public function getCreatedAt(): DateTimeImmutable { return \$this->createdAt; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CashMovement.php", $cashMovementCode);

$cashCountCode = "<?php\nnamespace App\Modules\CashManagement\Domain\Entities;\n\nuse DateTimeImmutable;\n\nclass CashCount\n{\n    public function __construct(\n        private string \$id,\n        private string \$cashSessionId,\n        private float \$countedAmount,\n        private float \$expectedAmount,\n        private float \$difference,\n        private ?string \$observations,\n        private string \$createdBy,\n        private ?DateTimeImmutable \$createdAt = null\n    ) {\n        \$this->createdAt = \$createdAt ?? new DateTimeImmutable();\n    }\n\n    public function getId(): string { return \$this->id; }\n    public function getCashSessionId(): string { return \$this->cashSessionId; }\n    public function getCountedAmount(): float { return \$this->countedAmount; }\n    public function getExpectedAmount(): float { return \$this->expectedAmount; }\n    public function getDifference(): float { return \$this->difference; }\n    public function getObservations(): ?string { return \$this->observations; }\n    public function getCreatedBy(): string { return \$this->createdBy; }\n    public function getCreatedAt(): DateTimeImmutable { return \$this->createdAt; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CashCount.php", $cashCountCode);

$cashSessionCode = "<?php\nnamespace App\Modules\CashManagement\Domain\Entities;\n\nuse App\Modules\CashManagement\Domain\ValueObjects\CashSessionStatus;\nuse App\Modules\CashManagement\Domain\ValueObjects\PaymentMethod;\nuse App\Modules\CashManagement\Domain\ValueObjects\MovementType;\nuse DateTimeImmutable;\nuse DomainException;\n\nclass CashSession\n{\n    /** @var CashMovement[] */\n    private array \$movements = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$branchId,\n        private ?string \$pointOfSaleId,\n        private string \$cashRegisterId,\n        private string \$openedBy,\n        private DateTimeImmutable \$openedAt,\n        private ?string \$closedBy,\n        private ?DateTimeImmutable \$closedAt,\n        private float \$openingBalance,\n        private float \$closingBalance,\n        private float \$expectedBalance,\n        private float \$difference,\n        private CashSessionStatus \$status\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getBranchId(): string { return \$this->branchId; }\n    public function getPointOfSaleId(): ?string { return \$this->pointOfSaleId; }\n    public function getCashRegisterId(): string { return \$this->cashRegisterId; }\n    public function getOpenedBy(): string { return \$this->openedBy; }\n    public function getOpenedAt(): DateTimeImmutable { return \$this->openedAt; }\n    public function getClosedBy(): ?string { return \$this->closedBy; }\n    public function getClosedAt(): ?DateTimeImmutable { return \$this->closedAt; }\n    public function getOpeningBalance(): float { return \$this->openingBalance; }\n    public function getClosingBalance(): float { return \$this->closingBalance; }\n    public function getExpectedBalance(): float { return \$this->expectedBalance; }\n    public function getDifference(): float { return \$this->difference; }\n    public function getStatus(): CashSessionStatus { return \$this->status; }\n    public function getMovements(): array { return \$this->movements; }\n\n    public function loadMovements(array \$movements): void\n    {\n        \$this->movements = \$movements;\n    }\n\n    public function addMovement(CashMovement \$movement): void\n    {\n        if (\$this->status->getValue() === CashSessionStatus::CLOSED) {\n            throw new DomainException(\"Cannot add movement to a closed session.\");\n        }\n\n        \$this->movements[] = \$movement;\n        \n        // Only CASH movements affect the physical cash register expected balance\n        if (\$movement->getPaymentMethod()->getValue() === PaymentMethod::CASH) {\n            \$this->expectedBalance += \$movement->getAmount();\n        }\n    }\n\n    public function close(string \$closedBy, CashCount \$count): void\n    {\n        if (\$this->status->getValue() === CashSessionStatus::CLOSED) {\n            throw new DomainException(\"Session is already closed.\");\n        }\n        if (\$count->getCashSessionId() !== \$this->id) {\n            throw new DomainException(\"Cash count does not belong to this session.\");\n        }\n\n        \$this->closedBy = \$closedBy;\n        \$this->closedAt = new DateTimeImmutable();\n        \$this->closingBalance = \$count->getCountedAmount();\n        \$this->difference = \$count->getDifference();\n        \$this->status = new CashSessionStatus(CashSessionStatus::CLOSED);\n    }\n}\n";
file_put_contents("$basePath/Domain/Entities/CashSession.php", $cashSessionCode);

// ---------------------------------------------------------
// DOMAIN: Repositories Interfaces
// ---------------------------------------------------------
$sessionRepoInterface = "<?php\nnamespace App\Modules\CashManagement\Domain\Repositories;\nuse App\Modules\CashManagement\Domain\Entities\CashSession;\ninterface CashSessionRepositoryInterface {\n    public function save(CashSession \$session): void;\n    public function findById(string \$id): ?CashSession;\n    public function findActiveSessionForRegister(string \$cashRegisterId): ?CashSession;\n}\n";
file_put_contents("$basePath/Domain/Repositories/CashSessionRepositoryInterface.php", $sessionRepoInterface);

$countRepoInterface = "<?php\nnamespace App\Modules\CashManagement\Domain\Repositories;\nuse App\Modules\CashManagement\Domain\Entities\CashCount;\ninterface CashCountRepositoryInterface {\n    public function save(CashCount \$count): void;\n    public function getLatestForSession(string \$sessionId): ?CashCount;\n}\n";
file_put_contents("$basePath/Domain/Repositories/CashCountRepositoryInterface.php", $countRepoInterface);

echo "Scaffolding de Domain (CashManagement) completo.\n";
