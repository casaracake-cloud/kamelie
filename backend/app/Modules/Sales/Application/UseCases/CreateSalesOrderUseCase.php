<?php

namespace App\Modules\Sales\Application\UseCases;

use App\Modules\Sales\Domain\Entities\SalesOrder;
use App\Modules\Sales\Domain\Entities\SalesOrderLine;
use App\Modules\Sales\Domain\Repositories\SalesOrderRepositoryInterface;
use App\Modules\Sales\Domain\ValueObjects\SalesOrderStatus;
use Illuminate\Support\Str;

class CreateSalesOrderUseCase
{
    public function __construct(private SalesOrderRepositoryInterface $soRepo) {}

    public function execute(string $companyId, string $customerId, string $currency, array $linesData): SalesOrder
    {
        $id = (string) Str::uuid();
        $number = $this->soRepo->nextNumber($companyId);
        
        $totalAmount = 0;
        foreach ($linesData as $lineData) {
            $totalAmount += $lineData['quantity'] * $lineData['unit_price'];
        }

        $so = new SalesOrder(
            $id,
            $companyId,
            $customerId,
            $number,
            new SalesOrderStatus(SalesOrderStatus::DRAFT),
            $currency,
            $totalAmount
        );

        foreach ($linesData as $lineData) {
            $so->addLine(new SalesOrderLine(
                (string) Str::uuid(),
                $lineData['variant_id'],
                $lineData['quantity'],
                $lineData['unit_price']
            ));
        }

        $this->soRepo->save($so);
        return $so;
    }
}
