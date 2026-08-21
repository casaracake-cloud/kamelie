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

@mkdir("$basePath/Infrastructure/Models", 0777, true);
@mkdir("$basePath/Infrastructure/Repositories", 0777, true);
@mkdir("$basePath/Presentation/Controllers", 0777, true);
@mkdir("$basePath/Presentation/Requests", 0777, true);

foreach ($entities as $entity => $config) {
    $parentDbCol = $config['parentId'];
    $parentIdCamel = lcfirst(str_replace('_', '', ucwords($parentDbCol, '_')));
    $extraArgs = $config['extraArgs'];
    
    // Convert extraArgs for models and repos
    $modelFillables = "'id',\n        'name',\n        '{$parentDbCol}',\n";
    $repoSaveArray = "'name' => \$entity->getName()->getValue(),\n                '{$parentDbCol}' => \$entity->get" . ucfirst($parentIdCamel) . "(),\n";
    $repoMapArgs = "";

    if ($extraArgs !== '') {
        $params = explode(',', trim($extraArgs, ', '));
        foreach ($params as $param) {
            preg_match('/\$(\w+)/', $param, $matches);
            $varName = $matches[1];
            $dbCol = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $varName));
            
            $modelFillables .= "        '{$dbCol}',\n";
            $repoSaveArray .= "                '{$dbCol}' => \$entity->get" . ucfirst($varName) . "(),\n";
            $repoMapArgs .= ", \$model->{$dbCol}";
        }
    }

    $tableName = strtolower(preg_replace('/(?<!^)[A-Z]/', '_$0', $entity));
    if (substr($tableName, -1) === 'y') {
        $tableName = substr($tableName, 0, -1) . 'ies';
    } else {
        $tableName .= 's';
    }

    // 1. Eloquent Model
    $modelPath = "$basePath/Infrastructure/Models/{$entity}Model.php";
    $modelCode = "<?php\n\nnamespace App\Modules\Catalog\Infrastructure\Models;\n\nuse Illuminate\Database\Eloquent\Model;\nuse Illuminate\Database\Eloquent\SoftDeletes;\n\nclass {$entity}Model extends Model\n{\n    use SoftDeletes;\n\n    protected \$table = '{$tableName}';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n\n    protected \$fillable = [\n        $modelFillables    ];\n}\n";
    file_put_contents($modelPath, $modelCode);

    // 2. Eloquent Repository
    $repoPath = "$basePath/Infrastructure/Repositories/Eloquent{$entity}Repository.php";
    $repoCode = "<?php\n\nnamespace App\Modules\Catalog\Infrastructure\Repositories;\n\nuse App\Modules\Catalog\Domain\Entities\\{$entity};\nuse App\Modules\Catalog\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\Catalog\Domain\ValueObjects\\{$entity}Name;\nuse App\Modules\Catalog\Infrastructure\Models\\{$entity}Model;\n\nclass Eloquent{$entity}Repository implements {$entity}RepositoryInterface\n{\n    public function save({$entity} \$entity): void\n    {\n        {$entity}Model::updateOrCreate(\n            ['id' => \$entity->getId()],\n            [\n$repoSaveArray            ]\n        );\n    }\n\n    public function findById(string \$id): ?{$entity}\n    {\n        \$model = {$entity}Model::find(\$id);\n        if (!\$model) return null;\n        return \$this->mapToDomain(\$model);\n    }\n\n    public function findBy" . ucfirst($parentIdCamel) . "(string \${$parentIdCamel}): array\n    {\n        return {$entity}Model::where('{$parentDbCol}', \${$parentIdCamel})\n            ->get()\n            ->map(fn (\$m) => \$this->mapToDomain(\$m))\n            ->toArray();\n    }\n\n    private function mapToDomain({$entity}Model \$model): {$entity}\n    {\n        return new {$entity}(\n            \$model->id,\n            new {$entity}Name(\$model->name),\n            \$model->{$parentDbCol}{$repoMapArgs}\n        );\n    }\n}\n";
    file_put_contents($repoPath, $repoCode);
}

// 3. Service Provider
$providerPath = "$basePath/Infrastructure/CatalogServiceProvider.php";
$providerCode = "<?php\n\nnamespace App\Modules\Catalog\Infrastructure;\n\nuse Illuminate\Support\ServiceProvider;\n";
$bindings = "";
foreach (array_keys($entities) as $entity) {
    $providerCode .= "use App\Modules\Catalog\Domain\Repositories\\{$entity}RepositoryInterface;\nuse App\Modules\Catalog\Infrastructure\Repositories\Eloquent{$entity}Repository;\n";
    $bindings .= "        \$this->app->bind({$entity}RepositoryInterface::class, Eloquent{$entity}Repository::class);\n";
}
$providerCode .= "\nclass CatalogServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n$bindings    }\n}\n";
file_put_contents($providerPath, $providerCode);

echo "Scaffolding completo de Infrastructure (Catalog).\n";
