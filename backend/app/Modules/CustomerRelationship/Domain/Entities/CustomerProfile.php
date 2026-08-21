<?php
namespace App\Modules\CustomerRelationship\Domain\Entities;
use App\Modules\CustomerRelationship\Domain\ValueObjects\CustomerSegment;
use App\Modules\CustomerRelationship\Domain\ValueObjects\PreferredChannel;
use DateTimeImmutable;

class CustomerProfile {
    private array $preferences = [];
    private array $tags = [];
    private array $importantDates = [];
    private array $notes = [];

    public function __construct(
        private string $id,
        private string $companyId,
        private string $customerId,
        private ?PreferredChannel $preferredChannel,
        private ?string $preferredPaymentMethod,
        private CustomerSegment $customerSegment,
        private int $loyaltyLevel,
        private ?string $generalNotes,
        private ?DateTimeImmutable $lastPurchaseDate,
        private int $totalPurchases,
        private float $totalSpent,
        private float $averageTicket,
        private string $status
    ) {}

    public function getId(): string { return $this->id; }
    public function getCompanyId(): string { return $this->companyId; }
    public function getCustomerId(): string { return $this->customerId; }
    public function getPreferredChannel(): ?PreferredChannel { return $this->preferredChannel; }
    public function getPreferredPaymentMethod(): ?string { return $this->preferredPaymentMethod; }
    public function getCustomerSegment(): CustomerSegment { return $this->customerSegment; }
    public function getLoyaltyLevel(): int { return $this->loyaltyLevel; }
    public function getGeneralNotes(): ?string { return $this->generalNotes; }
    public function getLastPurchaseDate(): ?DateTimeImmutable { return $this->lastPurchaseDate; }
    public function getTotalPurchases(): int { return $this->totalPurchases; }
    public function getTotalSpent(): float { return $this->totalSpent; }
    public function getAverageTicket(): float { return $this->averageTicket; }
    public function getStatus(): string { return $this->status; }

    public function getPreferences(): array { return $this->preferences; }
    public function getTags(): array { return $this->tags; }
    public function getImportantDates(): array { return $this->importantDates; }
    public function getNotes(): array { return $this->notes; }

    public function loadRelations(array $preferences, array $tags, array $importantDates, array $notes): void {
        $this->preferences = $preferences;
        $this->tags = $tags;
        $this->importantDates = $importantDates;
        $this->notes = $notes;
    }

    public function updateStatistics(float $newSpentAmount, DateTimeImmutable $purchaseDate): void {
        $this->totalPurchases++;
        $this->totalSpent += $newSpentAmount;
        $this->averageTicket = $this->totalSpent / $this->totalPurchases;
        
        if (!$this->lastPurchaseDate || $purchaseDate > $this->lastPurchaseDate) {
            $this->lastPurchaseDate = $purchaseDate;
        }

        // Automatic Segmentation Logic (Simple Rules)
        if ($this->totalPurchases > 10 || $this->totalSpent > 5000) {
            $this->customerSegment = new CustomerSegment(CustomerSegment::VIP);
        } elseif ($this->totalPurchases > 3) {
            $this->customerSegment = new CustomerSegment(CustomerSegment::FREQUENT);
        } else {
            $this->customerSegment = new CustomerSegment(CustomerSegment::NEW);
        }
    }

    public function addPreference(CustomerPreference $pref): void { $this->preferences[] = $pref; }
    public function addTag(CustomerTag $tag): void { $this->tags[] = $tag; }
    public function addImportantDate(CustomerImportantDate $date): void { $this->importantDates[] = $date; }
    public function addNote(CustomerNote $note): void { $this->notes[] = $note; }
}
