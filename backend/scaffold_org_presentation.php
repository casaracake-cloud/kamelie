<?php

$basePath = __DIR__ . '/app/Modules/Organization';

$entities = [
    'Branch' => ['parentId' => 'company_id'],
    'Warehouse' => ['parentId' => 'branch_id'],
    'ProductionCenter' => ['parentId' => 'branch_id'],
    'PointOfSale' => ['parentId' => 'branch_id'],
    'CashRegister' => ['parentId' => 'point_of_sale_id'],
];

foreach ($entities as $entity => $config) {
    $parentDbCol = $config['parentId'];
    $parentIdCamel = lcfirst(str_replace('_', '', ucwords($parentDbCol, '_')));

    // Request
    $requestPath = "$basePath/Presentation/Requests/Create{$entity}Request.php";
    $requestCode = "<?php\n\nnamespace App\Modules\Organization\Presentation\Requests;\n\nuse Illuminate\Foundation\Http\FormRequest;\n\nclass Create{$entity}Request extends FormRequest\n{\n    public function authorize(): bool\n    {\n        return true;\n    }\n\n    public function rules(): array\n    {\n        return [\n            'name' => ['required', 'string', 'min:2', 'max:255'],\n            '{$parentDbCol}' => ['required', 'uuid'],\n        ];\n    }\n}\n";
    if (!is_dir(dirname($requestPath))) mkdir(dirname($requestPath), 0777, true);
    file_put_contents($requestPath, $requestCode);

    // Controller
    $controllerPath = "$basePath/Presentation/Controllers/{$entity}Controller.php";
    
    // Si el nombre del caso de uso es RegisterCashRegister, ajustarlo
    $useCaseClass = $entity === 'CashRegister' ? "RegisterCashRegisterUseCase" : "Create{$entity}UseCase";

    $controllerCode = "<?php\n\nnamespace App\Modules\Organization\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\Organization\Application\UseCases\\{$useCaseClass};\nuse App\Modules\Organization\Presentation\Requests\Create{$entity}Request;\nuse Illuminate\Http\JsonResponse;\n\nclass {$entity}Controller extends Controller\n{\n    public function __construct(\n        private {$useCaseClass} \$createUseCase\n    ) {}\n\n    public function store(Create{$entity}Request \$request): JsonResponse\n    {\n        try {\n            \$entity = \$this->createUseCase->execute(\n                \$request->validated('name'),\n                \$request->validated('{$parentDbCol}')\n            );\n\n            return response()->json([\n                'message' => '{$entity} creado exitosamente.',\n                'id' => \$entity->getId(),\n            ], 201);\n        } catch (\Exception \$e) {\n            return response()->json(['message' => \$e->getMessage()], 400);\n        }\n    }\n}\n";
    file_put_contents($controllerPath, $controllerCode);
}

echo "Scaffolding completo de Controllers y Requests.\n";
