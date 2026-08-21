<?php

namespace App\Modules\Catalog\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Application\UseCases\CreatePriceListUseCase;
use App\Modules\Catalog\Presentation\Requests\CreatePriceListRequest;
use Illuminate\Http\JsonResponse;

class PriceListController extends Controller
{
    public function __construct(
        private CreatePriceListUseCase $createUseCase
    ) {}

    public function index(): JsonResponse
    {
        $data = \App\Modules\Catalog\Infrastructure\Models\PriceListModel::all();
        return response()->json(['data' => $data]);
    }

    public function store(CreatePriceListRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('company_id')
            );

            return response()->json([
                'message' => 'PriceList creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}

