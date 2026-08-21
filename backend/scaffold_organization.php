<?php

$basePath = __DIR__ . '/app/Modules/Organization';

$entities = [
    'Branch' => ['parentId' => 'companyId', 'parentType' => 'string'],
    'Warehouse' => ['parentId' => 'branchId', 'parentType' => 'string'],
    'ProductionCenter' => ['parentId' => 'branchId', 'parentType' => 'string'],
    'PointOfSale' => ['parentId' => 'branchId', 'parentType' => 'string'],
    'CashRegister' => ['parentId' => 'pointOfSaleId', 'parentType' => 'string'],
];

foreach ($entities as $entity => $config) {
    $parentId = $config['parentId'];
    
    // 1. Value Object (Name)
    $voPath = "$basePath/Domain/ValueObjects/{$entity}Name.php";
    $voCode = "<?php\n\nnamespace App\Modules\Organization\Domain\ValueObjects;\n\nuse InvalidArgumentException;\n\nclass {$entity}Name\n{\n    private string \$value;\n\n    public function __construct(string \$value)\n    {\n        \$value = trim(\$value);\n        if (strlen(\$value) < 2) {\n            throw new InvalidArgumentException('El nombre debe tener al menos 2 caracteres.');\n        }\n        \$this->value = \$value;\n    }\n\n    public function getValue(): string\n    {\n        return \$this->value;\n    }\n}\n";
    file_put_contents($voPath, $voCode);

    // 2. Event
    $eventPath = "$basePath/Domain/Events/{$entity}Created.php";
    $eventCode = "<?php\n\nnamespace App\Modules\Organization\Domain\Events;\n\nclass {$entity}Created\n{\n    public function __construct(\n        public readonly string \$id,\n        public readonly string \$name,\n        public readonly string \${$parentId}\n    ) {}\n}\n";
    file_put_contents($eventPath, $eventCode);

    // 3. Aggregate Root
    $arPath = "$basePath/Domain/Entities/{$entity}.php";
    $arCode = "<?php\n\nnamespace App\Modules\Organization\Domain\Entities;\n\nuse App\Modules\Organization\Domain\ValueObjects\\{$entity}Name;\nuse App\Modules\Organization\Domain\Events\\{$entity}Created;\n\nclass {$entity}\n{\n    private string \$id;\n    private {$entity}Name \$name;\n    private string \${$parentId};\n    private array \$domainEvents = [];\n\n    public function __construct(string \$id, {$entity}Name \$name, string \${$parentId})\n    {\n        \$this->id = \$id;\n        \$this->name = \$name;\n        \$this->{$parentId} = \${$parentId};\n    }\n\n    public static function create(string \$id, {$entity}Name \$name, string \${$parentId}): self\n    {\n        \$entity = new self(\$id, \$name, \${$parentId});\n        \$entity->recordDomainEvent(new {$entity}Created(\$id, \$name->getValue(), \${$parentId}));\n        return \$entity;\n    }\n\n    public function getId(): string { return \$this->id; }\n    public function getName(): {$entity}Name { return \$this->name; }\n    public function get" . ucfirst($parentId) . "(): string { return \$this->{$parentId}; }\n\n    public function updateName({$entity}Name \$newName): void\n    {\n        \$this->name = \$newName;\n    }\n\n    public function pullDomainEvents(): array\n    {\n        \$events = \$this->domainEvents;\n        \$this->domainEvents = [];\n        return \$events;\n    }\n\n    private function recordDomainEvent(object \$event): void\n    {\n        \$this->domainEvents[] = \$event;\n    }\n}\n";
    file_put_contents($arPath, $arCode);

    // 4. Repository Interface
    $repoPath = "$basePath/Domain/Repositories/{$entity}RepositoryInterface.php";
    $repoCode = "<?php\n\nnamespace App\Modules\Organization\Domain\Repositories;\n\nuse App\Modules\Organization\Domain\Entities\\{$entity};\n\ninterface {$entity}RepositoryInterface\n{\n    public function save({$entity} \$entity): void;\n    public function findById(string \$id): ?{$entity};\n    public function findBy" . ucfirst($parentId) . "(string \${$parentId}): array;\n}\n";
    file_put_contents($repoPath, $repoCode);

    // 5. Create Use Case
    $createUseCasePath = "$basePath/Application/UseCases/Create{$entity}UseCase.php";
    $createUseCaseCode = "<?php\n\nnamespace App\Modules\Organization\Application\UseCases;\n\nuse App\Modules\Organization\Domain\Entities\\{$entity};\nuse App\Modules\Organization\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\Organization\Domain\ValueObjects\\{$entity}Name;\nuse Illuminate\Support\Str;\n\nclass Create{$entity}UseCase\n{\n    public function __construct(\n        private {$entity}RepositoryInterface \$repository\n    ) {}\n\n    public function execute(string \$name, string \${$parentId}): {$entity}\n    {\n        \$entity = {$entity}::create(\n            Str::uuid()->toString(),\n            new {$entity}Name(\$name),\n            \${$parentId}\n        );\n        \$this->repository->save(\$entity);\n        return \$entity;\n    }\n}\n";
    if (!is_dir(dirname($createUseCasePath))) mkdir(dirname($createUseCasePath), 0777, true);
    file_put_contents($createUseCasePath, $createUseCaseCode);
}

echo "Scaffolding completo de Domain & Application.\n";
