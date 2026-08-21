<?php

namespace App\Modules\CashManagement\Infrastructure\Repositories;

use App\Modules\CashManagement\Domain\Entities\CashSession;
use App\Modules\CashManagement\Domain\Entities\CashMovement;
use App\Modules\CashManagement\Domain\Repositories\CashSessionRepositoryInterface;
use App\Modules\CashManagement\Domain\ValueObjects\CashSessionStatus;
use App\Modules\CashManagement\Domain\ValueObjects\MovementType;
use App\Modules\CashManagement\Domain\ValueObjects\PaymentMethod;
use App\Modules\CashManagement\Infrastructure\Models\CashSessionModel;
use DateTimeImmutable;

class EloquentCashSessionRepository implements CashSessionRepositoryInterface
{
    public function save(CashSession $session): void
    {
        $model = CashSessionModel::updateOrCreate(
            ['id' => $session->getId()],
            [
                'company_id' => $session->getCompanyId(),
                'branch_id' => $session->getBranchId(),
                'point_of_sale_id' => $session->getPointOfSaleId(),
                'cash_register_id' => $session->getCashRegisterId(),
                'opened_by' => $session->getOpenedBy(),
                'opened_at' => $session->getOpenedAt()->format('Y-m-d H:i:s'),
                'closed_by' => $session->getClosedBy(),
                'closed_at' => $session->getClosedAt() ? $session->getClosedAt()->format('Y-m-d H:i:s') : null,
                'opening_balance' => $session->getOpeningBalance(),
                'closing_balance' => $session->getClosingBalance(),
                'expected_balance' => $session->getExpectedBalance(),
                'difference' => $session->getDifference(),
                'status' => $session->getStatus()->getValue()
            ]
        );

        foreach ($session->getMovements() as $movement) {
            $model->movements()->updateOrCreate(
                ['id' => $movement->getId()],
                [
                    'movement_type' => $movement->getMovementType()->getValue(),
                    'amount' => $movement->getAmount(),
                    'payment_method' => $movement->getPaymentMethod()->getValue(),
                    'reference_type' => $movement->getReferenceType(),
                    'reference_id' => $movement->getReferenceId(),
                    'reference_number' => $movement->getReferenceNumber(),
                    'notes' => $movement->getNotes(),
                    'created_by' => $movement->getCreatedBy(),
                    'created_at' => $movement->getCreatedAt()->format('Y-m-d H:i:s')
                ]
            );
        }
    }

    public function findById(string $id): ?CashSession
    {
        $model = CashSessionModel::with('movements')->find($id);
        if (!$model) return null;

        $session = new CashSession(
            $model->id,
            $model->company_id,
            $model->branch_id,
            $model->point_of_sale_id,
            $model->cash_register_id,
            $model->opened_by,
            new DateTimeImmutable($model->opened_at->format('Y-m-d H:i:s')),
            $model->closed_by,
            $model->closed_at ? new DateTimeImmutable($model->closed_at->format('Y-m-d H:i:s')) : null,
            (float) $model->opening_balance,
            (float) $model->closing_balance,
            (float) $model->expected_balance,
            (float) $model->difference,
            new CashSessionStatus($model->status)
        );

        $movements = [];
        foreach ($model->movements as $mModel) {
            $movements[] = new CashMovement(
                $mModel->id,
                $mModel->cash_session_id,
                new MovementType($mModel->movement_type),
                (float) $mModel->amount,
                new PaymentMethod($mModel->payment_method),
                $mModel->reference_type,
                $mModel->reference_id,
                $mModel->reference_number,
                $mModel->notes,
                $mModel->created_by,
                new DateTimeImmutable($mModel->created_at->format('Y-m-d H:i:s'))
            );
        }
        $session->loadMovements($movements);

        return $session;
    }

    public function findActiveSessionForRegister(string $cashRegisterId): ?CashSession
    {
        $model = CashSessionModel::where('cash_register_id', $cashRegisterId)
            ->where('status', CashSessionStatus::OPEN)
            ->first();
            
        if (!$model) return null;
        return $this->findById($model->id);
    }
}
