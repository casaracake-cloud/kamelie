<?php

namespace App\Modules\Catalog\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Application\UseCases\CreateBrandUseCase;
use App\Modules\Catalog\Presentation\Requests\CreateBrandRequest;
use Illuminate\Http\JsonResponse;

class BrandController extends Controller
{
    public function __construct(
        private CreateBrandUseCase $createUseCase
    ) {}

    public function index(): JsonResponse
    {
        $data = \App\Modules\Catalog\Infrastructure\Models\BrandModel::all();
        return response()->json(['data' => $data]);
    }

    public function store(CreateBrandRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('company_id')
            );

            return response()->json([
                'message' => 'Brand creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function update(\Illuminate\Http\Request $request, string $id): JsonResponse
    {
        try {
            $brand = \App\Modules\Catalog\Infrastructure\Models\BrandModel::findOrFail($id);
            $brand->name = $request->input('name');
            $brand->save();

            return response()->json([
                'message' => 'Brand actualizado exitosamente.',
                'id' => $brand->id,
            ], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}

