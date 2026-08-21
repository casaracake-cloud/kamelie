<?php
namespace App\Modules\Reports\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Reports\Application\UseCases\GetDashboardKpisUseCase;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private GetDashboardKpisUseCase $getKpis) {}

    public function getKpis(Request $request)
    {
        // In a real app we get this from the Auth user's organization
        $companyId = '00000000-0000-0000-0000-000000000001';
        $kpis = $this->getKpis->execute($companyId);
        return response()->json($kpis);
    }
}
