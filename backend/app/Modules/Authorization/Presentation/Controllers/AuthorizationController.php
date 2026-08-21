<?php

namespace App\Modules\Authorization\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Authorization\Application\UseCases\CreateRoleUseCase;
use App\Modules\Authorization\Application\UseCases\ListPermissionsUseCase;
use App\Modules\Authorization\Application\UseCases\ListRolesUseCase;
use App\Modules\Authorization\Presentation\Requests\CreateRoleRequest;
use Illuminate\Http\JsonResponse;

class AuthorizationController extends Controller
{
    private CreateRoleUseCase $createRoleUseCase;
    private ListRolesUseCase $listRolesUseCase;
    private ListPermissionsUseCase $listPermissionsUseCase;

    public function __construct(
        CreateRoleUseCase $createRoleUseCase,
        ListRolesUseCase $listRolesUseCase,
        ListPermissionsUseCase $listPermissionsUseCase
    ) {
        $this->createRoleUseCase = $createRoleUseCase;
        $this->listRolesUseCase = $listRolesUseCase;
        $this->listPermissionsUseCase = $listPermissionsUseCase;
    }

    public function storeRole(CreateRoleRequest $request): JsonResponse
    {
        try {
            $role = $this->createRoleUseCase->execute(
                $request->validated('name'),
                $request->validated('description', ''),
                $request->attributes->get('tenantUser')->company_id,
                $request->validated('permission_ids', [])
            );

            return response()->json([
                'message' => 'Rol creado exitosamente.',
                'data' => $this->formatRole($role),
            ], 201);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function indexRoles(\Illuminate\Http\Request $request): JsonResponse
    {
        $roles = $this->listRolesUseCase->execute($request->attributes->get('tenantUser')->company_id);

        $data = array_map(fn ($role) => $this->formatRole($role), $roles);

        return response()->json(['data' => $data]);
    }

    public function indexPermissions(): JsonResponse
    {
        $permissions = $this->listPermissionsUseCase->execute();

        $data = array_map(fn ($p) => [
            'id' => $p->getId(),
            'key' => $p->getKey()->getValue(),
            'module' => $p->getKey()->getModule(),
            'action' => $p->getKey()->getAction(),
            'description' => $p->getDescription(),
        ], $permissions);

        return response()->json(['data' => $data]);
    }

    private function formatRole($role): array
    {
        return [
            'id' => $role->getId(),
            'name' => $role->getName()->getValue(),
            'description' => $role->getDescription(),
            'company_id' => $role->getCompanyId(),
            'is_global' => $role->isGlobal(),
            'permissions' => array_map(fn ($p) => [
                'id' => $p->getId(),
                'key' => $p->getKey()->getValue(),
                'description' => $p->getDescription(),
            ], $role->getPermissions()),
        ];
    }
}
