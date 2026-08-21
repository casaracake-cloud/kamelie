<?php

namespace App\Modules\CashManagement\Infrastructure\Repositories;

use App\Modules\CashManagement\Domain\Entities\CashCount;
use App\Modules\CashManagement\Domain\Repositories\CashCountRepositoryInterface;
use App\Modules\CashManagement\Infrastructure\Models\CashCountModel;
use DateTimeImmutable;

class EloquentCashCountRepository implements CashCountRepositoryInterface
{
    public function save(CashCount $count): void
    {
        CashCountModel::updateOrCreate(
            ['id' => $count->getId()],
            [
                'cash_session_id' => $count->getCashSessionId(),
                'counted_amount' => $count->getCountedAmount(),
                'expected_amount' => $count->getExpectedAmount(),
                'difference' => $count->getDifference(),
                'observations' => $count->getObservations(),
                'created_by' => $count->getCreatedBy(),
                'created_at' => $count->getCreatedAt()->format('Y-m-d H:i:s')
            ]
        );
    }

    public function getLatestForSession(string $sessionId): ?CashCount
    {
        $model = CashCountModel::where('cash_session_id', $sessionId)
            ->orderBy('created_at', 'desc')
            ->first();

        if (!$model) return null;

        return new CashCount(
            $model->id,
            $model->cash_session_id,
            (float) $model->counted_amount,
            (float) $model->expected_amount,
            (float) $model->difference,
            $model->observations,
            $model->created_by,
            new DateTimeImmutable($model->created_at->format('Y-m-d H:i:s'))
        );
    }
}
