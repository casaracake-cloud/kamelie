<?php

namespace App\Modules\Organization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Application\UseCases\CreateProductionCenterUseCase;
use App\Modules\Organization\Presentation\Requests\CreateProductionCenterRequest;
use Illuminate\Http\JsonResponse;

class ProductionCenterController extends Controller
{
    public function __construct(
        private CreateProductionCenterUseCase $createUseCase
    ) {}

    public function store(CreateProductionCenterRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('branch_id')
            );

            return response()->json([
                'message' => 'ProductionCenter creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
