<?php
namespace App\Modules\Reports\Application\UseCases;

use App\Modules\Reports\Domain\Queries\SalesReportsQueriesInterface;

class GetSalesReportUseCase
{
    public function __construct(private SalesReportsQueriesInterface $queries) {}

    public function execute(string $companyId, string $startDate, string $endDate): array
    {
        return $this->queries->getSalesByDateRange($companyId, $startDate, $endDate);
    }
}
