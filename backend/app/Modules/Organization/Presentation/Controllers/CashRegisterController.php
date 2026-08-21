<?php

namespace App\Modules\Organization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Application\UseCases\RegisterCashRegisterUseCase;
use App\Modules\Organization\Presentation\Requests\CreateCashRegisterRequest;
use Illuminate\Http\JsonResponse;

class CashRegisterController extends Controller
{
    public function __construct(
        private RegisterCashRegisterUseCase $createUseCase
    ) {}

    public function store(CreateCashRegisterRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('point_of_sale_id')
            );

            return response()->json([
                'message' => 'CashRegister creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
