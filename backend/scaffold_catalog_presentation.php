<?php

$basePath = __DIR__ . '/app/Modules/Catalog';

$entities = [
    'Category' => ['parentId' => 'company_id', 'extraArgs' => ''],
    'Brand' => ['parentId' => 'company_id', 'extraArgs' => ''],
    'Unit' => ['parentId' => 'company_id', 'extraArgs' => ", 'abbreviation' => ['required', 'string', 'max:10']"],
    'Product' => ['parentId' => 'company_id', 'extraArgs' => ", 'category_id' => ['required', 'uuid'], 'brand_id' => ['required', 'uuid'], 'base_unit_id' => ['required', 'uuid'], 'type' => ['required', 'string', 'in:physical,service']"],
    'Variant' => ['parentId' => 'product_id', 'extraArgs' => ", 'sku' => ['required', 'string', 'max:100']"],
    'PriceList' => ['parentId' => 'company_id', 'extraArgs' => ''],
];

foreach ($entities as $entity => $config) {
    $parentDbCol = $config['parentId'];
    $extraArgs = $config['extraArgs'];

    // Request
    $requestPath = "$basePath/Presentation/Requests/Create{$entity}Request.php";
    $requestCode = "<?php\n\nnamespace App\Modules\Catalog\Presentation\Requests;\n\nuse Illuminate\Foundation\Http\FormRequest;\n\nclass Create{$entity}Request extends FormRequest\n{\n    public function authorize(): bool\n    {\n        return true;\n    }\n\n    public function rules(): array\n    {\n        return [\n            'name' => ['required', 'string', 'min:1', 'max:255'],\n            '{$parentDbCol}' => ['required', 'uuid']{$extraArgs}\n        ];\n    }\n}\n";
    file_put_contents($requestPath, $requestCode);

    // Controller
    $controllerPath = "$basePath/Presentation/Controllers/{$entity}Controller.php";
    
    $executeArgs = "\$request->validated('name'),\n                \$request->validated('{$parentDbCol}')";
    
    if ($extraArgs !== '') {
        // extract keys from extraArgs
        preg_match_all("/'(\w+)'\s*=>/", $extraArgs, $matches);
        foreach ($matches[1] as $key) {
            $executeArgs .= ",\n                \$request->validated('{$key}')";
        }
    }

    $controllerCode = "<?php\n\nnamespace App\Modules\Catalog\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\Catalog\Application\UseCases\Create{$entity}UseCase;\nuse App\Modules\Catalog\Presentation\Requests\Create{$entity}Request;\nuse Illuminate\Http\JsonResponse;\n\nclass {$entity}Controller extends Controller\n{\n    public function __construct(\n        private Create{$entity}UseCase \$createUseCase\n    ) {}\n\n    public function store(Create{$entity}Request \$request): JsonResponse\n    {\n        try {\n            \$entity = \$this->createUseCase->execute(\n                $executeArgs\n            );\n\n            return response()->json([\n                'message' => '{$entity} creado exitosamente.',\n                'id' => \$entity->getId(),\n            ], 201);\n        } catch (\Exception \$e) {\n            return response()->json(['message' => \$e->getMessage()], 400);\n        }\n    }\n}\n";
    file_put_contents($controllerPath, $controllerCode);
}

echo "Scaffolding completo de Presentation (Catalog).\n";
