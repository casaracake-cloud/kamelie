<?php

$basePath = __DIR__ . '/app/Modules/CustomerRelationship';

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
$segmentVO = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\ValueObjects;\n\nclass CustomerSegment\n{\n    public const NEW = 'New';\n    public const FREQUENT = 'Frequent';\n    public const VIP = 'VIP';\n    public const INACTIVE = 'Inactive';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::NEW, self::FREQUENT, self::VIP, self::INACTIVE])) {\n            throw new \InvalidArgumentException(\"Invalid Segment: \$value\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/CustomerSegment.php", $segmentVO);

$channelVO = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\ValueObjects;\n\nclass PreferredChannel\n{\n    public const PHYSICAL_STORE = 'PhysicalStore';\n    public const WHATSAPP = 'WhatsApp';\n    public const WEB = 'Web';\n    public const DELIVERY = 'Delivery';\n    public const MARKETPLACE = 'Marketplace';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [\n            self::PHYSICAL_STORE, self::WHATSAPP, self::WEB, self::DELIVERY, self::MARKETPLACE\n        ])) {\n            throw new \InvalidArgumentException(\"Invalid Channel: \$value\");\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/ValueObjects/PreferredChannel.php", $channelVO);

// ---------------------------------------------------------
// DOMAIN: Events
// ---------------------------------------------------------
$events = [
    'CustomerProfileCreated', 'CustomerProfileUpdated', 'CustomerPreferenceAdded', 
    'CustomerPreferenceUpdated', 'CustomerTagAssigned', 'CustomerTagRemoved', 
    'CustomerStatisticsUpdated', 'CustomerImportantDateRegistered', 'CustomerNoteAdded'
];
foreach ($events as $evt) {
    $evtCode = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Events;\n\nclass {$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
    file_put_contents("$basePath/Domain/Events/{$evt}.php", $evtCode);
}

// ---------------------------------------------------------
// DOMAIN: Entities
// ---------------------------------------------------------
$preferenceCode = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Entities;\nclass CustomerPreference {\n    public function __construct(\n        private string \$id, private string \$profileId, private string \$type, private string \$value\n    ) {}\n    public function getId(): string { return \$this->id; }\n    public function getProfileId(): string { return \$this->profileId; }\n    public function getType(): string { return \$this->type; }\n    public function getValue(): string { return \$this->value; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CustomerPreference.php", $preferenceCode);

$tagCode = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Entities;\nclass CustomerTag {\n    public function __construct(\n        private string \$id, private string \$profileId, private string \$tagName\n    ) {}\n    public function getId(): string { return \$this->id; }\n    public function getProfileId(): string { return \$this->profileId; }\n    public function getTagName(): string { return \$this->tagName; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CustomerTag.php", $tagCode);

$dateCode = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Entities;\nclass CustomerImportantDate {\n    public function __construct(\n        private string \$id, private string \$profileId, private \DateTimeImmutable \$date, private string \$description\n    ) {}\n    public function getId(): string { return \$this->id; }\n    public function getProfileId(): string { return \$this->profileId; }\n    public function getDate(): \DateTimeImmutable { return \$this->date; }\n    public function getDescription(): string { return \$this->description; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CustomerImportantDate.php", $dateCode);

$noteCode = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Entities;\nclass CustomerNote {\n    public function __construct(\n        private string \$id, private string \$profileId, private string \$note\n    ) {}\n    public function getId(): string { return \$this->id; }\n    public function getProfileId(): string { return \$this->profileId; }\n    public function getNote(): string { return \$this->note; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CustomerNote.php", $noteCode);

$profileCode = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Entities;\nuse App\Modules\CustomerRelationship\Domain\ValueObjects\CustomerSegment;\nuse App\Modules\CustomerRelationship\Domain\ValueObjects\PreferredChannel;\nuse DateTimeImmutable;\n\nclass CustomerProfile {\n    private array \$preferences = [];\n    private array \$tags = [];\n    private array \$importantDates = [];\n    private array \$notes = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$customerId,\n        private ?PreferredChannel \$preferredChannel,\n        private ?string \$preferredPaymentMethod,\n        private CustomerSegment \$customerSegment,\n        private int \$loyaltyLevel,\n        private ?string \$generalNotes,\n        private ?DateTimeImmutable \$lastPurchaseDate,\n        private int \$totalPurchases,\n        private float \$totalSpent,\n        private float \$averageTicket,\n        private string \$status\n    ) {}\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getCustomerId(): string { return \$this->customerId; }\n    public function getPreferredChannel(): ?PreferredChannel { return \$this->preferredChannel; }\n    public function getPreferredPaymentMethod(): ?string { return \$this->preferredPaymentMethod; }\n    public function getCustomerSegment(): CustomerSegment { return \$this->customerSegment; }\n    public function getLoyaltyLevel(): int { return \$this->loyaltyLevel; }\n    public function getGeneralNotes(): ?string { return \$this->generalNotes; }\n    public function getLastPurchaseDate(): ?DateTimeImmutable { return \$this->lastPurchaseDate; }\n    public function getTotalPurchases(): int { return \$this->totalPurchases; }\n    public function getTotalSpent(): float { return \$this->totalSpent; }\n    public function getAverageTicket(): float { return \$this->averageTicket; }\n    public function getStatus(): string { return \$this->status; }\n\n    public function getPreferences(): array { return \$this->preferences; }\n    public function getTags(): array { return \$this->tags; }\n    public function getImportantDates(): array { return \$this->importantDates; }\n    public function getNotes(): array { return \$this->notes; }\n\n    public function loadRelations(array \$preferences, array \$tags, array \$importantDates, array \$notes): void {\n        \$this->preferences = \$preferences;\n        \$this->tags = \$tags;\n        \$this->importantDates = \$importantDates;\n        \$this->notes = \$notes;\n    }\n\n    public function updateStatistics(float \$newSpentAmount, DateTimeImmutable \$purchaseDate): void {\n        \$this->totalPurchases++;\n        \$this->totalSpent += \$newSpentAmount;\n        \$this->averageTicket = \$this->totalSpent / \$this->totalPurchases;\n        \n        if (!\$this->lastPurchaseDate || \$purchaseDate > \$this->lastPurchaseDate) {\n            \$this->lastPurchaseDate = \$purchaseDate;\n        }\n\n        // Automatic Segmentation Logic (Simple Rules)\n        if (\$this->totalPurchases > 10 || \$this->totalSpent > 5000) {\n            \$this->customerSegment = new CustomerSegment(CustomerSegment::VIP);\n        } elseif (\$this->totalPurchases > 3) {\n            \$this->customerSegment = new CustomerSegment(CustomerSegment::FREQUENT);\n        } else {\n            \$this->customerSegment = new CustomerSegment(CustomerSegment::NEW);\n        }\n    }\n\n    public function addPreference(CustomerPreference \$pref): void { \$this->preferences[] = \$pref; }\n    public function addTag(CustomerTag \$tag): void { \$this->tags[] = \$tag; }\n    public function addImportantDate(CustomerImportantDate \$date): void { \$this->importantDates[] = \$date; }\n    public function addNote(CustomerNote \$note): void { \$this->notes[] = \$note; }\n}\n";
file_put_contents("$basePath/Domain/Entities/CustomerProfile.php", $profileCode);

// ---------------------------------------------------------
// DOMAIN: Repositories Interfaces
// ---------------------------------------------------------
$profileRepoInterface = "<?php\nnamespace App\Modules\CustomerRelationship\Domain\Repositories;\nuse App\Modules\CustomerRelationship\Domain\Entities\CustomerProfile;\ninterface CustomerProfileRepositoryInterface {\n    public function save(CustomerProfile \$profile): void;\n    public function findById(string \$id): ?CustomerProfile;\n    public function findByCustomerId(string \$customerId): ?CustomerProfile;\n}\n";
file_put_contents("$basePath/Domain/Repositories/CustomerProfileRepositoryInterface.php", $profileRepoInterface);

echo "Scaffolding de Domain (CRM) completo.\n";
