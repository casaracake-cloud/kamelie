<?php

namespace App\Modules\Organization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Application\UseCases\CreatePointOfSaleUseCase;
use App\Modules\Organization\Presentation\Requests\CreatePointOfSaleRequest;
use Illuminate\Http\JsonResponse;

class PointOfSaleController extends Controller
{
    public function __construct(
        private CreatePointOfSaleUseCase $createUseCase
    ) {}

    public function store(CreatePointOfSaleRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('branch_id')
            );

            return response()->json([
                'message' => 'PointOfSale creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
