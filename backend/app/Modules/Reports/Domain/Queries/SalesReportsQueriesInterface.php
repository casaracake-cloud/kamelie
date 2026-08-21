<?php
namespace App\Modules\Reports\Domain\Queries;

interface SalesReportsQueriesInterface
{
    public function getSalesByDateRange(string $companyId, string $startDate, string $endDate): array;
}
