<?php

namespace App\Modules\Users\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Users\Application\UseCases\ChangeUserRoleUseCase;
use App\Modules\Users\Application\UseCases\CreateUserUseCase;
use App\Modules\Users\Application\UseCases\ListUsersUseCase;
use App\Modules\Users\Presentation\Requests\ChangeUserRoleRequest;
use App\Modules\Users\Presentation\Requests\CreateUserRequest;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    private CreateUserUseCase $createUserUseCase;
    private ListUsersUseCase $listUsersUseCase;
    private ChangeUserRoleUseCase $changeUserRoleUseCase;

    public function __construct(
        CreateUserUseCase $createUserUseCase,
        ListUsersUseCase $listUsersUseCase,
        ChangeUserRoleUseCase $changeUserRoleUseCase
    ) {
        $this->createUserUseCase = $createUserUseCase;
        $this->listUsersUseCase = $listUsersUseCase;
        $this->changeUserRoleUseCase = $changeUserRoleUseCase;
    }

    public function index(Request $request): JsonResponse
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;

        $users = $this->listUsersUseCase->execute($companyId);

        $data = array_map(fn ($u) => $this->formatUser($u), $users);

        return response()->json(['data' => $data]);
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        try {
            $user = $this->createUserUseCase->execute(
                $request->validated('identity_id'),
                $request->attributes->get('tenantUser')->company_id,
                $request->validated('role_id'),
                $request->validated('first_name'),
                $request->validated('last_name')
            );

            return response()->json([
                'message' => 'Usuario creado exitosamente.',
                'data' => $this->formatUser($user),
            ], 201);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function changeRole(ChangeUserRoleRequest $request, string $id): JsonResponse
    {
        try {
            $companyId = $request->attributes->get('tenantUser')->company_id;
            abort_unless(\App\Modules\Users\Infrastructure\Models\UserModel::where('id', $id)->where('company_id', $companyId)->exists(), 404);
            abort_unless(\App\Modules\Authorization\Infrastructure\Models\RoleModel::where('id', $request->validated('role_id'))->where('company_id', $companyId)->exists(), 422, 'El rol no pertenece a la empresa activa.');
            $this->changeUserRoleUseCase->execute(
                $id,
                $request->validated('role_id')
            );

            return response()->json(['message' => 'Rol actualizado exitosamente.']);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    private function formatUser($user): array
    {
        return [
            'id' => $user->getId(),
            'identity_id' => $user->getIdentityId(),
            'company_id' => $user->getCompanyId(),
            'role_id' => $user->getRoleId(),
            'first_name' => $user->getFirstName()->getValue(),
            'last_name' => $user->getLastName()->getValue(),
            'status' => $user->getStatus()->value,
        ];
    }
}
