<?php
namespace App\Modules\Workflow\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Workflow\Infrastructure\Models\WorkflowModel;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function index(Request $request)
    {
        $companyId = '00000000-0000-0000-0000-000000000001';
        $workflows = WorkflowModel::where('company_id', $companyId)->get();
        return response()->json(['data' => $workflows]);
    }
}
