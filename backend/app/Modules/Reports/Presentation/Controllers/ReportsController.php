<?php
namespace App\Modules\Reports\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Application\UseCases\GetSalesReportUseCase;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function __construct(private GetSalesReportUseCase $getSales) {}

    public function getSales(Request $request)
    {
        $companyId = '00000000-0000-0000-0000-000000000001';
        $start = $request->query('start_date', date('Y-m-01'));
        $end = $request->query('end_date', date('Y-m-d'));
        
        $data = $this->getSales->execute($companyId, $start, $end);
        return response()->json(['data' => $data]);
    }
}
