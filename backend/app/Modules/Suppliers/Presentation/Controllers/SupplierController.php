<?php

namespace App\Modules\Suppliers\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Suppliers\Application\UseCases\CreateSupplierUseCase;
use App\Modules\Suppliers\Presentation\Requests\CreateSupplierRequest;
use Illuminate\Http\JsonResponse;

class SupplierController extends Controller
{
    public function __construct(
        private CreateSupplierUseCase $useCase
    ) {}

    public function index(): JsonResponse
    {
        $suppliers = \App\Modules\Suppliers\Infrastructure\Models\SupplierModel::all();
        return response()->json(['data' => $suppliers]);
    }

    public function store(CreateSupplierRequest $request): JsonResponse
    {
        try {
            // user ID from auth token
            $userId = $request->user()->id ?? null;
            
            $companyId = $request->company_id;
            if ($companyId === '00000000-0000-0000-0000-000000000000') {
                $company = \Illuminate\Support\Facades\DB::table('companies')->first();
                if ($company) {
                    $companyId = $company->id;
                }
            }

            $entity = $this->useCase->execute($companyId, $request->name, $request->tax_id, $userId);
            return response()->json(['message' => 'Supplier creado', 'id' => $entity->getId(), 'code' => $entity->getCode()], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 400);
        }
    }
}
