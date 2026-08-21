<?php

namespace App\Modules\Authorization\Application\UseCases;

use App\Modules\Authorization\Domain\Entities\Role;
use App\Modules\Authorization\Domain\Events\RoleCreated;
use App\Modules\Authorization\Domain\Repositories\PermissionRepositoryInterface;
use App\Modules\Authorization\Domain\Repositories\RoleRepositoryInterface;
use App\Modules\Authorization\Domain\ValueObjects\RoleName;
use Illuminate\Support\Str;

class CreateRoleUseCase
{
    private RoleRepositoryInterface $roleRepository;
    private PermissionRepositoryInterface $permissionRepository;

    public function __construct(
        RoleRepositoryInterface $roleRepository,
        PermissionRepositoryInterface $permissionRepository
    ) {
        $this->roleRepository = $roleRepository;
        $this->permissionRepository = $permissionRepository;
    }

    /**
     * @param string[] $permissionIds
     */
    public function execute(
        string $name,
        string $description,
        ?string $companyId = null,
        array $permissionIds = []
    ): Role {
        $roleName = new RoleName($name);

        // Regla de negocio: no puede existir otro rol con el mismo nombre en la misma empresa
        if ($this->roleRepository->findByName($roleName, $companyId) !== null) {
            throw new \DomainException("Ya existe un rol con el nombre '{$roleName->getValue()}' en este contexto.");
        }

        $role = Role::create(Str::uuid()->toString(), $roleName, $description, $companyId);

        // Asignar permisos iniciales si se proporcionaron
        if (!empty($permissionIds)) {
            $permissions = $this->permissionRepository->findByIds($permissionIds);
            foreach ($permissions as $permission) {
                $role->assignPermission($permission);
            }
        }

        $this->roleRepository->save($role);

        event(new RoleCreated($role->getId(), $role->getName()->getValue(), $role->getCompanyId()));

        return $role;
    }
}
