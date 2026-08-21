<?php

namespace App\Modules\Catalog\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Application\UseCases\CreateUnitUseCase;
use App\Modules\Catalog\Presentation\Requests\CreateUnitRequest;
use Illuminate\Http\JsonResponse;

class UnitController extends Controller
{
    public function __construct(
        private CreateUnitUseCase $createUseCase
    ) {}

    public function index(): JsonResponse
    {
        $data = \App\Modules\Catalog\Infrastructure\Models\UnitModel::all();
        return response()->json(['data' => $data]);
    }

    public function store(CreateUnitRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('company_id'),
                $request->validated('abbreviation')
            );

            return response()->json([
                'message' => 'Unit creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}

