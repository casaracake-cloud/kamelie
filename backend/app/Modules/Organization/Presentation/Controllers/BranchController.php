<?php

namespace App\Modules\Organization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Application\UseCases\CreateBranchUseCase;
use App\Modules\Organization\Presentation\Requests\CreateBranchRequest;
use Illuminate\Http\JsonResponse;

class BranchController extends Controller
{
    public function __construct(
        private CreateBranchUseCase $createUseCase
    ) {}

    public function store(CreateBranchRequest $request): JsonResponse
    {
        try {
            $entity = $this->createUseCase->execute(
                $request->validated('name'),
                $request->validated('company_id')
            );

            return response()->json([
                'message' => 'Branch creado exitosamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}
