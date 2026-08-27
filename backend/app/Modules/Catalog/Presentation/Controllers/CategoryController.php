<?php

namespace App\Modules\Catalog\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Application\UseCases\CreateCategoryUseCase;
use App\Modules\Catalog\Presentation\Requests\CreateCategoryRequest;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function __construct(
        private CreateCategoryUseCase $createUseCase
    ) {}

    public function index(): JsonResponse
    {
        $data = \App\Modules\Catalog\Infrastructure\Models\CategoryModel::all();
        return response()->json(['data' => $data]);
    }

    public function store(CreateCategoryRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('company_id')
            );

            return response()->json([
                'message' => 'Category creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function update(\Illuminate\Http\Request $request, $id): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:255']);
        try {
            $category = \App\Modules\Catalog\Infrastructure\Models\CategoryModel::findOrFail($id);
            $category->update(['name' => $request->name]);
            return response()->json(['message' => 'Categoría actualizada exitosamente.']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
