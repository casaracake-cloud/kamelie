<?php
namespace App\Modules\CustomerRelationship\Infrastructure\Repositories;

use App\Modules\CustomerRelationship\Domain\Entities\CustomerProfile;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerPreference;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerTag;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerImportantDate;
use App\Modules\CustomerRelationship\Domain\Entities\CustomerNote;
use App\Modules\CustomerRelationship\Domain\Repositories\CustomerProfileRepositoryInterface;
use App\Modules\CustomerRelationship\Domain\ValueObjects\CustomerSegment;
use App\Modules\CustomerRelationship\Domain\ValueObjects\PreferredChannel;
use App\Modules\CustomerRelationship\Infrastructure\Models\CustomerProfileModel;
use DateTimeImmutable;

class EloquentCustomerProfileRepository implements CustomerProfileRepositoryInterface
{
    public function save(CustomerProfile $profile): void
    {
        $model = CustomerProfileModel::updateOrCreate(
            ['id' => $profile->getId()],
            [
                'company_id' => $profile->getCompanyId(),
                'customer_id' => $profile->getCustomerId(),
                'preferred_channel' => $profile->getPreferredChannel()?->getValue(),
                'preferred_payment_method' => $profile->getPreferredPaymentMethod(),
                'customer_segment' => $profile->getCustomerSegment()->getValue(),
                'loyalty_level' => $profile->getLoyaltyLevel(),
                'notes' => $profile->getGeneralNotes(),
                'last_purchase_date' => $profile->getLastPurchaseDate()?->format('Y-m-d H:i:s'),
                'total_purchases' => $profile->getTotalPurchases(),
                'total_spent' => $profile->getTotalSpent(),
                'average_ticket' => $profile->getAverageTicket(),
                'status' => $profile->getStatus()
            ]
        );

        // Save preferences
        foreach ($profile->getPreferences() as $pref) {
            $model->preferences()->updateOrCreate(
                ['id' => $pref->getId()],
                ['preference_type' => $pref->getType(), 'value' => $pref->getValue()]
            );
        }

        // Save tags
        foreach ($profile->getTags() as $tag) {
            $model->tags()->updateOrCreate(
                ['id' => $tag->getId()],
                ['tag_name' => $tag->getTagName()]
            );
        }
    }

    public function findById(string $id): ?CustomerProfile
    {
        $model = CustomerProfileModel::with(['preferences', 'tags'])->find($id);
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    public function findByCustomerId(string $customerId): ?CustomerProfile
    {
        $model = CustomerProfileModel::with(['preferences', 'tags'])->where('customer_id', $customerId)->first();
        if (!$model) return null;
        return $this->mapToDomain($model);
    }

    private function mapToDomain(CustomerProfileModel $model): CustomerProfile
    {
        $profile = new CustomerProfile(
            $model->id,
            $model->company_id,
            $model->customer_id,
            $model->preferred_channel ? new PreferredChannel($model->preferred_channel) : null,
            $model->preferred_payment_method,
            new CustomerSegment($model->customer_segment),
            $model->loyalty_level,
            $model->notes,
            $model->last_purchase_date ? new DateTimeImmutable($model->last_purchase_date->format('Y-m-d H:i:s')) : null,
            $model->total_purchases,
            $model->total_spent,
            $model->average_ticket,
            $model->status
        );

        $prefs = [];
        foreach ($model->preferences as $p) {
            $prefs[] = new CustomerPreference($p->id, $p->customer_profile_id, $p->preference_type, $p->value);
        }

        $tags = [];
        foreach ($model->tags as $t) {
            $tags[] = new CustomerTag($t->id, $t->customer_profile_id, $t->tag_name);
        }

        $profile->loadRelations($prefs, $tags, [], []);
        return $profile;
    }
}
