<?php

$modules = ['Customers' => 'Customer', 'Suppliers' => 'Supplier'];

foreach ($modules as $module => $entity) {
    $basePath = __DIR__ . "/app/Modules/{$module}";

    @mkdir("$basePath/Domain/ValueObjects", 0777, true);
    @mkdir("$basePath/Domain/Events", 0777, true);
    @mkdir("$basePath/Domain/Entities", 0777, true);
    @mkdir("$basePath/Domain/Repositories", 0777, true);
    @mkdir("$basePath/Application/UseCases", 0777, true);
    @mkdir("$basePath/Infrastructure/Models", 0777, true);
    @mkdir("$basePath/Infrastructure/Repositories", 0777, true);
    @mkdir("$basePath/Presentation/Controllers", 0777, true);
    @mkdir("$basePath/Presentation/Requests", 0777, true);

    // VOs
    $voNameCode = "<?php\n\nnamespace App\Modules\\{$module}\Domain\ValueObjects;\n\nclass {$entity}Name\n{\n    public function __construct(private string \$value) {}\n    public function getValue(): string { return \$this->value; }\n}\n";
    file_put_contents("$basePath/Domain/ValueObjects/{$entity}Name.php", $voNameCode);

    $voStatusCode = "<?php\n\nnamespace App\Modules\\{$module}\Domain\ValueObjects;\n\nclass {$entity}Status\n{\n    public const ACTIVE = 'Active';\n    public const INACTIVE = 'Inactive';\n    public const SUSPENDED = 'Suspended';\n\n    public function __construct(private string \$value)\n    {\n        if (!in_array(\$value, [self::ACTIVE, self::INACTIVE, self::SUSPENDED])) {\n            throw new \InvalidArgumentException('Invalid status');\n        }\n    }\n    public function getValue(): string { return \$this->value; }\n}\n";
    file_put_contents("$basePath/Domain/ValueObjects/{$entity}Status.php", $voStatusCode);

    // Events
    foreach (['Created', 'Updated', 'Activated', 'Deactivated'] as $evt) {
        $evtCode = "<?php\n\nnamespace App\Modules\\{$module}\Domain\Events;\n\nclass {$entity}{$evt}\n{\n    public function __construct(public readonly string \$id) {}\n}\n";
        file_put_contents("$basePath/Domain/Events/{$entity}{$evt}.php", $evtCode);
    }

    // Entity
    $arCode = "<?php\n\nnamespace App\Modules\\{$module}\Domain\Entities;\n\nuse App\Modules\\{$module}\Domain\ValueObjects\\{$entity}Name;\nuse App\Modules\\{$module}\Domain\ValueObjects\\{$entity}Status;\nuse App\Modules\\{$module}\Domain\Events\\{$entity}Created;\n\nclass {$entity}\n{\n    private array \$domainEvents = [];\n\n    public function __construct(\n        private string \$id,\n        private string \$companyId,\n        private string \$code,\n        private {$entity}Name \$name,\n        private string \$taxId,\n        private {$entity}Status \$status,\n        private ?string \$createdBy = null,\n        private ?string \$updatedBy = null,\n        private ?string \$deletedBy = null\n    ) {}\n\n    public static function create(string \$id, string \$companyId, string \$code, string \$name, string \$taxId, string \$createdBy): self\n    {\n        \$entity = new self(\$id, \$companyId, \$code, new {$entity}Name(\$name), \$taxId, new {$entity}Status({$entity}Status::ACTIVE), \$createdBy, \$createdBy);\n        \$entity->recordDomainEvent(new {$entity}Created(\$id));\n        return \$entity;\n    }\n\n    public function getId(): string { return \$this->id; }\n    public function getCompanyId(): string { return \$this->companyId; }\n    public function getCode(): string { return \$this->code; }\n    public function getName(): {$entity}Name { return \$this->name; }\n    public function getTaxId(): string { return \$this->taxId; }\n    public function getStatus(): {$entity}Status { return \$this->status; }\n    public function getCreatedBy(): ?string { return \$this->createdBy; }\n    public function getUpdatedBy(): ?string { return \$this->updatedBy; }\n    public function getDeletedBy(): ?string { return \$this->deletedBy; }\n\n    public function pullDomainEvents(): array\n    {\n        \$events = \$this->domainEvents;\n        \$this->domainEvents = [];\n        return \$events;\n    }\n\n    private function recordDomainEvent(object \$event): void\n    {\n        \$this->domainEvents[] = \$event;\n    }\n}\n";
    file_put_contents("$basePath/Domain/Entities/{$entity}.php", $arCode);

    // Repo Interface
    $repoIntCode = "<?php\n\nnamespace App\Modules\\{$module}\Domain\Repositories;\n\nuse App\Modules\\{$module}\Domain\Entities\\{$entity};\n\ninterface {$entity}RepositoryInterface\n{\n    public function save({$entity} \$entity): void;\n    public function findById(string \$id): ?{$entity};\n    public function countByCompany(string \$companyId): int;\n}\n";
    file_put_contents("$basePath/Domain/Repositories/{$entity}RepositoryInterface.php", $repoIntCode);

    // Create Use Case
    $ucCode = "<?php\n\nnamespace App\Modules\\{$module}\Application\UseCases;\n\nuse App\Modules\\{$module}\Domain\Entities\\{$entity};\nuse App\Modules\\{$module}\Domain\Repositories\\{$entity}RepositoryInterface;\nuse Illuminate\Support\Str;\n\nclass Create{$entity}UseCase\n{\n    public function __construct(private {$entity}RepositoryInterface \$repository) {}\n\n    public function execute(string \$companyId, string \$name, string \$taxId, string \$createdBy): {$entity}\n    {\n        \$count = \$this->repository->countByCompany(\$companyId);\n        \$prefix = '{$entity}' === 'Customer' ? 'CUS' : 'SUP';\n        \$code = \$prefix . '-' . str_pad((string)(\$count + 1), 6, '0', STR_PAD_LEFT);\n\n        \$entity = {$entity}::create(Str::uuid()->toString(), \$companyId, \$code, \$name, \$taxId, \$createdBy);\n        \$this->repository->save(\$entity);\n        return \$entity;\n    }\n}\n";
    file_put_contents("$basePath/Application/UseCases/Create{$entity}UseCase.php", $ucCode);

    // Model
    $tableName = strtolower($module);
    $modelCode = "<?php\n\nnamespace App\Modules\\{$module}\Infrastructure\Models;\n\nuse Illuminate\Database\Eloquent\Model;\nuse Illuminate\Database\Eloquent\SoftDeletes;\n\nclass {$entity}Model extends Model\n{\n    use SoftDeletes;\n    protected \$table = '{$tableName}';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'code', 'name', 'tax_id', 'status', 'created_by', 'updated_by', 'deleted_by'];\n\n    // Reserved for future extensions\n    // public function sales() { ... }\n    // public function invoices() { ... }\n    // public function purchases() { ... }\n}\n";
    file_put_contents("$basePath/Infrastructure/Models/{$entity}Model.php", $modelCode);

    // Repo Impl
    $repoImplCode = "<?php\n\nnamespace App\Modules\\{$module}\Infrastructure\Repositories;\n\nuse App\Modules\\{$module}\Domain\Entities\\{$entity};\nuse App\Modules\\{$module}\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\\{$module}\Domain\ValueObjects\\{$entity}Name;\nuse App\Modules\\{$module}\Domain\ValueObjects\\{$entity}Status;\nuse App\Modules\\{$module}\Infrastructure\Models\\{$entity}Model;\n\nclass Eloquent{$entity}Repository implements {$entity}RepositoryInterface\n{\n    public function save({$entity} \$entity): void\n    {\n        {$entity}Model::updateOrCreate(\n            ['id' => \$entity->getId()],\n            [\n                'company_id' => \$entity->getCompanyId(),\n                'code' => \$entity->getCode(),\n                'name' => \$entity->getName()->getValue(),\n                'tax_id' => \$entity->getTaxId(),\n                'status' => \$entity->getStatus()->getValue(),\n                'created_by' => \$entity->getCreatedBy(),\n                'updated_by' => \$entity->getUpdatedBy(),\n                'deleted_by' => \$entity->getDeletedBy(),\n            ]\n        );\n    }\n\n    public function findById(string \$id): ?{$entity}\n    {\n        \$model = {$entity}Model::find(\$id);\n        if (!\$model) return null;\n        return new {$entity}(\$model->id, \$model->company_id, \$model->code, new {$entity}Name(\$model->name), \$model->tax_id, new {$entity}Status(\$model->status), \$model->created_by, \$model->updated_by, \$model->deleted_by);\n    }\n\n    public function countByCompany(string \$companyId): int\n    {\n        return {$entity}Model::where('company_id', \$companyId)->count();\n    }\n}\n";
    file_put_contents("$basePath/Infrastructure/Repositories/Eloquent{$entity}Repository.php", $repoImplCode);

    // Service Provider
    $spCode = "<?php\n\nnamespace App\Modules\\{$module}\Infrastructure;\n\nuse Illuminate\Support\ServiceProvider;\nuse App\Modules\\{$module}\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\\{$module}\Infrastructure\Repositories\Eloquent{$entity}Repository;\n\nclass {$module}ServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n        \$this->app->bind({$entity}RepositoryInterface::class, Eloquent{$entity}Repository::class);\n    }\n}\n";
    file_put_contents("$basePath/Infrastructure/{$module}ServiceProvider.php", $spCode);

    // Request
    $reqCode = "<?php\n\nnamespace App\Modules\\{$module}\Presentation\Requests;\n\nuse Illuminate\Foundation\Http\FormRequest;\n\nclass Create{$entity}Request extends FormRequest\n{\n    public function authorize(): bool { return true; }\n    public function rules(): array {\n        return [\n            'company_id' => ['required', 'uuid'],\n            'name' => ['required', 'string', 'max:255'],\n            'tax_id' => ['required', 'string', 'max:100'],\n        ];\n    }\n}\n";
    file_put_contents("$basePath/Presentation/Requests/Create{$entity}Request.php", $reqCode);

    // Controller
    $ctrlCode = "<?php\n\nnamespace App\Modules\\{$module}\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\\{$module}\Application\UseCases\Create{$entity}UseCase;\nuse App\Modules\\{$module}\Presentation\Requests\Create{$entity}Request;\nuse Illuminate\Http\JsonResponse;\n\nclass {$entity}Controller extends Controller\n{\n    public function __construct(private Create{$entity}UseCase \$useCase) {}\n\n    public function store(Create{$entity}Request \$request): JsonResponse\n    {\n        try {\n            // user ID from auth token\n            \$userId = \$request->user()->id ?? 'system';\n            \$entity = \$this->useCase->execute(\$request->company_id, \$request->name, \$request->tax_id, \$userId);\n            return response()->json(['message' => '{$entity} creado', 'id' => \$entity->getId(), 'code' => \$entity->getCode()], 201);\n        } catch (\Exception \$e) {\n            return response()->json(['message' => \$e->getMessage()], 400);\n        }\n    }\n}\n";
    file_put_contents("$basePath/Presentation/Controllers/{$entity}Controller.php", $ctrlCode);
}

echo "Scaffolding de Customers & Suppliers completo.\n";
