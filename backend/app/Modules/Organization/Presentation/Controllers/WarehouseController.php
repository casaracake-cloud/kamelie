<?php

namespace App\Modules\Organization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Application\UseCases\CreateWarehouseUseCase;
use App\Modules\Organization\Presentation\Requests\CreateWarehouseRequest;
use Illuminate\Http\JsonResponse;

class WarehouseController extends Controller
{
    public function __construct(
        private CreateWarehouseUseCase $createUseCase
    ) {}

    public function store(CreateWarehouseRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('branch_id')
            );

            return response()->json([
                'message' => 'Warehouse creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
