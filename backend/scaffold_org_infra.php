<?php

$basePath = __DIR__ . '/app/Modules/Organization';

$entities = [
    'Branch' => ['parentId' => 'company_id', 'parentType' => 'string'],
    'Warehouse' => ['parentId' => 'branch_id', 'parentType' => 'string'],
    'ProductionCenter' => ['parentId' => 'branch_id', 'parentType' => 'string'],
    'PointOfSale' => ['parentId' => 'branch_id', 'parentType' => 'string'],
    'CashRegister' => ['parentId' => 'point_of_sale_id', 'parentType' => 'string'],
];

foreach ($entities as $entity => $config) {
    $parentDbCol = $config['parentId'];
    $parentIdCamel = lcfirst(str_replace('_', '', ucwords($parentDbCol, '_')));
    
    // 1. Eloquent Model
    $tableName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $entity)) . 's';
    if ($tableName === 'branchs') $tableName = 'branches'; // fix plural

    $modelPath = "$basePath/Infrastructure/Models/{$entity}Model.php";
    $modelCode = "<?php\n\nnamespace App\Modules\Organization\Infrastructure\Models;\n\nuse Illuminate\Database\Eloquent\Model;\nuse Illuminate\Database\Eloquent\SoftDeletes;\n\nclass {$entity}Model extends Model\n{\n    use SoftDeletes;\n\n    protected \$table = '{$tableName}';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n\n    protected \$fillable = [\n        'id',\n        'name',\n        '{$parentDbCol}',\n    ];\n}\n";
    file_put_contents($modelPath, $modelCode);

    // 2. Eloquent Repository
    $repoPath = "$basePath/Infrastructure/Repositories/Eloquent{$entity}Repository.php";
    $repoCode = "<?php\n\nnamespace App\Modules\Organization\Infrastructure\Repositories;\n\nuse App\Modules\Organization\Domain\Entities\\{$entity};\nuse App\Modules\Organization\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\Organization\Domain\ValueObjects\\{$entity}Name;\nuse App\Modules\Organization\Infrastructure\Models\\{$entity}Model;\n\nclass Eloquent{$entity}Repository implements {$entity}RepositoryInterface\n{\n    public function save({$entity} \$entity): void\n    {\n        {$entity}Model::updateOrCreate(\n            ['id' => \$entity->getId()],\n            [\n                'name' => \$entity->getName()->getValue(),\n                '{$parentDbCol}' => \$entity->get" . ucfirst($parentIdCamel) . "()\n            ]\n        );\n    }\n\n    public function findById(string \$id): ?{$entity}\n    {\n        \$model = {$entity}Model::find(\$id);\n        if (!\$model) return null;\n        return \$this->mapToDomain(\$model);\n    }\n\n    public function findBy" . ucfirst($parentIdCamel) . "(string \${$parentIdCamel}): array\n    {\n        return {$entity}Model::where('{$parentDbCol}', \${$parentIdCamel})\n            ->get()\n            ->map(fn (\$m) => \$this->mapToDomain(\$m))\n            ->toArray();\n    }\n\n    private function mapToDomain({$entity}Model \$model): {$entity}\n    {\n        return new {$entity}(\n            \$model->id,\n            new {$entity}Name(\$model->name),\n            \$model->{$parentDbCol}\n        );\n    }\n}\n";
    file_put_contents($repoPath, $repoCode);
}

echo "Scaffolding completo de Infrastructure.\n";
