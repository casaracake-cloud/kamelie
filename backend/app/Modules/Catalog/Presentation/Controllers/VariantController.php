<?php

namespace App\Modules\Catalog\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Application\UseCases\CreateVariantUseCase;
use App\Modules\Catalog\Presentation\Requests\CreateVariantRequest;
use Illuminate\Http\JsonResponse;

class VariantController extends Controller
{
    public function __construct(
        private CreateVariantUseCase $createUseCase
    ) {}

    public function index(): JsonResponse
    {
        $data = \App\Modules\Catalog\Infrastructure\Models\VariantModel::all();
        return response()->json(['data' => $data]);
    }

    public function store(CreateVariantRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('product_id'),
                $request->validated('sku')
            );

            return response()->json([
                'message' => 'Variant creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}

