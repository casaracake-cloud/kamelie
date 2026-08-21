<?php

namespace App\Modules\Organization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Organization\Application\UseCases\CreateCompanyUseCase;
use App\Modules\Organization\Application\UseCases\ListCompaniesUseCase;
use App\Modules\Organization\Presentation\Requests\CreateCompanyRequest;
use Illuminate\Http\JsonResponse;

class CompanyController extends Controller
{
    private CreateCompanyUseCase $createCompanyUseCase;
    private ListCompaniesUseCase $listCompaniesUseCase;

    public function __construct(
        CreateCompanyUseCase $createCompanyUseCase,
        ListCompaniesUseCase $listCompaniesUseCase
    ) {
        $this->createCompanyUseCase = $createCompanyUseCase;
        $this->listCompaniesUseCase = $listCompaniesUseCase;
    }

    public function store(CreateCompanyRequest $request): JsonResponse
    {
        try {
            $company = $this->createCompanyUseCase->execute(
                $request->validated('name'),
                $request->validated('tax_identifier')
            );

            return response()->json([
                'message' => 'Empresa creada exitosamente.',
                'data' => [
                    'id' => $company->getId(),
                    'name' => $company->getName()->getValue(),
                    'tax_identifier' => $company->getTaxIdentifier()->getValue(),
                    'status' => $company->getStatus()->value,
                ],
            ], 201);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function index(): JsonResponse
    {
        $companies = $this->listCompaniesUseCase->execute();

        $data = array_map(fn ($company) => [
            'id' => $company->getId(),
            'name' => $company->getName()->getValue(),
            'tax_identifier' => $company->getTaxIdentifier()->getValue(),
            'status' => $company->getStatus()->value,
        ], $companies);

        return response()->json(['data' => $data]);
    }
}
