<?php

$basePath = __DIR__ . '/app/Modules/Catalog';

$entities = [
    'Category' => ['parentId' => 'company_id', 'extraArgs' => ''],
    'Brand' => ['parentId' => 'company_id', 'extraArgs' => ''],
    'Unit' => ['parentId' => 'company_id', 'extraArgs' => ', public readonly string $abbreviation'],
    'Product' => ['parentId' => 'company_id', 'extraArgs' => ', public readonly string $categoryId, public readonly string $brandId, public readonly string $baseUnitId, public readonly string $type'],
    'Variant' => ['parentId' => 'product_id', 'extraArgs' => ', public readonly string $sku'],
    'PriceList' => ['parentId' => 'company_id', 'extraArgs' => ''],
];

@mkdir("$basePath/Domain/ValueObjects", 0777, true);
@mkdir("$basePath/Domain/Events", 0777, true);
@mkdir("$basePath/Domain/Entities", 0777, true);
@mkdir("$basePath/Domain/Repositories", 0777, true);
@mkdir("$basePath/Application/UseCases", 0777, true);

foreach ($entities as $entity => $config) {
    $parentDbCol = $config['parentId'];
    $parentIdCamel = lcfirst(str_replace('_', '', ucwords($parentDbCol, '_')));
    $extraArgs = $config['extraArgs'];
    
    // Convert extraArgs for constructor mapping
    $extraConstructParams = '';
    $extraFields = '';
    $extraGetters = '';
    $extraCreateArgs = '';
    $extraEventParams = '';
    
    if ($extraArgs !== '') {
        $params = explode(',', trim($extraArgs, ', '));
        foreach ($params as $param) {
            $param = trim($param);
            // $param is like "public readonly string $sku"
            preg_match('/\$(\w+)/', $param, $matches);
            $varName = $matches[1];
            $extraConstructParams .= ", string \$$varName";
            $extraFields .= "    private string \$$varName;\n";
            $extraGetters .= "    public function get" . ucfirst($varName) . "(): string { return \$this->$varName; }\n";
            $extraCreateArgs .= ", \$$varName";
            $extraEventParams .= ", public readonly string \$$varName";
        }
    }

    // 1. Value Object (Name)
    $voPath = "$basePath/Domain/ValueObjects/{$entity}Name.php";
    $voCode = "<?php\n\nnamespace App\Modules\Catalog\Domain\ValueObjects;\n\nuse InvalidArgumentException;\n\nclass {$entity}Name\n{\n    private string \$value;\n\n    public function __construct(string \$value)\n    {\n        \$value = trim(\$value);\n        if (strlen(\$value) < 1) {\n            throw new InvalidArgumentException('El nombre no puede estar vacío.');\n        }\n        \$this->value = \$value;\n    }\n\n    public function getValue(): string\n    {\n        return \$this->value;\n    }\n}\n";
    file_put_contents($voPath, $voCode);

    // 2. Event
    $eventPath = "$basePath/Domain/Events/{$entity}Created.php";
    $eventCode = "<?php\n\nnamespace App\Modules\Catalog\Domain\Events;\n\nclass {$entity}Created\n{\n    public function __construct(\n        public readonly string \$id,\n        public readonly string \$name,\n        public readonly string \${$parentIdCamel}{$extraEventParams}\n    ) {}\n}\n";
    file_put_contents($eventPath, $eventCode);

    // 3. Aggregate Root
    $arPath = "$basePath/Domain/Entities/{$entity}.php";
    $arCode = "<?php\n\nnamespace App\Modules\Catalog\Domain\Entities;\n\nuse App\Modules\Catalog\Domain\ValueObjects\\{$entity}Name;\nuse App\Modules\Catalog\Domain\Events\\{$entity}Created;\n\nclass {$entity}\n{\n    private string \$id;\n    private {$entity}Name \$name;\n    private string \${$parentIdCamel};\n$extraFields    private array \$domainEvents = [];\n\n    public function __construct(string \$id, {$entity}Name \$name, string \${$parentIdCamel}{$extraConstructParams})\n    {\n        \$this->id = \$id;\n        \$this->name = \$name;\n        \$this->{$parentIdCamel} = \${$parentIdCamel};\n";
    if ($extraArgs !== '') {
        $params = explode(',', trim($extraArgs, ', '));
        foreach ($params as $param) {
            preg_match('/\$(\w+)/', $param, $matches);
            $varName = $matches[1];
            $arCode .= "        \$this->$varName = \$$varName;\n";
        }
    }
    $arCode .= "    }\n\n    public static function create(string \$id, {$entity}Name \$name, string \${$parentIdCamel}{$extraConstructParams}): self\n    {\n        \$entity = new self(\$id, \$name, \${$parentIdCamel}{$extraCreateArgs});\n        \$entity->recordDomainEvent(new {$entity}Created(\$id, \$name->getValue(), \${$parentIdCamel}{$extraCreateArgs}));\n        return \$entity;\n    }\n\n    public function getId(): string { return \$this->id; }\n    public function getName(): {$entity}Name { return \$this->name; }\n    public function get" . ucfirst($parentIdCamel) . "(): string { return \$this->{$parentIdCamel}; }\n$extraGetters\n    public function updateName({$entity}Name \$newName): void\n    {\n        \$this->name = \$newName;\n    }\n\n    public function pullDomainEvents(): array\n    {\n        \$events = \$this->domainEvents;\n        \$this->domainEvents = [];\n        return \$events;\n    }\n\n    private function recordDomainEvent(object \$event): void\n    {\n        \$this->domainEvents[] = \$event;\n    }\n}\n";
    file_put_contents($arPath, $arCode);

    // 4. Repository Interface
    $repoPath = "$basePath/Domain/Repositories/{$entity}RepositoryInterface.php";
    $repoCode = "<?php\n\nnamespace App\Modules\Catalog\Domain\Repositories;\n\nuse App\Modules\Catalog\Domain\Entities\\{$entity};\n\ninterface {$entity}RepositoryInterface\n{\n    public function save({$entity} \$entity): void;\n    public function findById(string \$id): ?{$entity};\n    public function findBy" . ucfirst($parentIdCamel) . "(string \${$parentIdCamel}): array;\n}\n";
    file_put_contents($repoPath, $repoCode);

    // 5. Create Use Case
    $createUseCasePath = "$basePath/Application/UseCases/Create{$entity}UseCase.php";
    $createUseCaseCode = "<?php\n\nnamespace App\Modules\Catalog\Application\UseCases;\n\nuse App\Modules\Catalog\Domain\Entities\\{$entity};\nuse App\Modules\Catalog\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\Catalog\Domain\ValueObjects\\{$entity}Name;\nuse Illuminate\Support\Str;\n\nclass Create{$entity}UseCase\n{\n    public function __construct(\n        private {$entity}RepositoryInterface \$repository\n    ) {}\n\n    public function execute(string \$name, string \${$parentIdCamel}{$extraConstructParams}): {$entity}\n    {\n        \$entity = {$entity}::create(\n            Str::uuid()->toString(),\n            new {$entity}Name(\$name),\n            \${$parentIdCamel}{$extraCreateArgs}\n        );\n        \$this->repository->save(\$entity);\n        return \$entity;\n    }\n}\n";
    file_put_contents($createUseCasePath, $createUseCaseCode);
}

echo "Scaffolding completo de Catalog (Domain & Application).\n";
