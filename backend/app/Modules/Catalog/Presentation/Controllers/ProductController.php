<?php

namespace App\Modules\Catalog\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Application\UseCases\CreateProductUseCase;
use App\Modules\Catalog\Infrastructure\Models\BrandModel;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Catalog\Infrastructure\Models\VariantModel;
use App\Modules\Catalog\Presentation\Requests\CreateProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct(
        private CreateProductUseCase $createUseCase
    ) {}

    public function index(Request $request): JsonResponse
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $products = ProductModel::with(['baseUnit', 'variants'])
            ->where('company_id', $companyId)
            ->get();

        return response()->json(['data' => $products]);
    }

    public function store(CreateProductRequest $request): JsonResponse
    {
        try {
            $companyId = $request->attributes->get('tenantUser')->company_id;
            $name = $this->cleanName((string) $request->validated('name'));

            if ($duplicate = $this->findDuplicate($companyId, $name)) {
                return $this->duplicateResponse($duplicate);
            }

            $brandId = $request->validated('brand_id');
            if (!$brandId) {
                $brandId = BrandModel::firstOrCreate(
                    ['company_id' => $companyId, 'name' => 'Sin marca'],
                    ['id' => (string) Str::uuid()]
                )->id;
            }

            $entity = $this->createUseCase->execute(
                $name,
                $companyId,
                $request->validated('category_id'),
                $brandId,
                $request->validated('base_unit_id'),
                $request->validated('type')
            );

            $product = ProductModel::findOrFail($entity->getId());
            $imageUrl = null;
            if ($request->hasFile('image_url')) {
                $path = $request->file('image_url')->store('products', 'public');
                $imageUrl = \Illuminate\Support\Facades\Storage::url($path);
            }

            $product->update([
                'product_type' => $request->validated('product_type') ?? 'FinishedGood',
                'base_price' => $request->validated('base_price') ?? 0,
                'image_url' => $imageUrl,
            ]);

            VariantModel::firstOrCreate(
                ['product_id' => $product->id, 'name' => 'Estandar'],
                ['id' => (string) Str::uuid(), 'sku' => 'SKU-' . strtoupper(substr(str_replace('-', '', $product->id), 0, 10))]
            );

            return response()->json([
                'message' => 'Producto creado correctamente.',
                'id' => $entity->getId(),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $companyId = $request->attributes->get('tenantUser')->company_id;
            $product = ProductModel::where('company_id', $companyId)->findOrFail($id);
            $payload = $request->only(['name', 'category_id', 'brand_id', 'base_unit_id', 'type', 'base_price', 'product_type', 'sales_fulfillment']);

            if ($request->hasFile('image_url')) {
                $path = $request->file('image_url')->store('products', 'public');
                $payload['image_url'] = \Illuminate\Support\Facades\Storage::url($path);
            } elseif ($request->has('image_url') && is_null($request->input('image_url'))) {
                $payload['image_url'] = null;
            }

            if (array_key_exists('name', $payload) && trim((string) $payload['name']) !== '') {
                $payload['name'] = $this->cleanName((string) $payload['name']);
                if ($duplicate = $this->findDuplicate($companyId, $payload['name'], $product->id)) {
                    return $this->duplicateResponse($duplicate);
                }
            }

            $product->update($payload);
            return response()->json(['message' => 'Producto actualizado correctamente.']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    private function cleanName(string $name): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $name));
    }

    private function normalizedName(string $name): string
    {
        return Str::lower(Str::ascii($this->cleanName($name)));
    }

    private function findDuplicate(string $companyId, string $name, ?string $ignoreId = null): ?ProductModel
    {
        $normalizedName = $this->normalizedName($name);

        return ProductModel::where('company_id', $companyId)
            ->get(['id', 'name'])
            ->first(function (ProductModel $product) use ($normalizedName, $ignoreId) {
                return $product->id !== $ignoreId && $this->normalizedName($product->name) === $normalizedName;
            });
    }

    private function duplicateResponse(ProductModel $product): JsonResponse
    {
        $message = "Ya existe el producto '{$product->name}'. Usa esa ficha para ingresar stock o edítala; no crees un duplicado.";

        return response()->json([
            'message' => $message,
            'errors' => ['name' => [$message]],
        ], 422);
    }
}