<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Catalog\Infrastructure\Models\ProductModel;
use App\Modules\Catalog\Infrastructure\Models\CategoryModel;
use App\Modules\Organization\Infrastructure\Models\CompanyModel;
use App\Modules\Organization\Infrastructure\Models\WarehouseModel;
use App\Modules\Inventory\Infrastructure\Models\StockLevelModel;
use App\Modules\Sales\Infrastructure\Models\SalesOrderModel;
use Illuminate\Http\Request;

class StoreController extends Controller
{
    /** Public mobile storefront: campaign, categories and saleable stock. */
    public function catalog(Request $request)
    {
        $company = CompanyModel::query()->orderBy('created_at')->first();
        if (! $company) {
            return response()->json(['settings' => null, 'categories' => [], 'products' => []]);
        }

        $products = ProductModel::query()
            ->where('company_id', $company->id)
            ->where('is_published', true)
            ->where('product_type', 'FinishedGood')
            ->whereHas('variants.stockLevels', fn ($levels) => $levels->whereRaw('quantity_on_hand > quantity_reserved'))
            ->when($request->filled('category_id'), fn ($query) => $query->where('category_id', $request->category_id))
            ->when($request->filled('search'), fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', ['%' . mb_strtolower($request->search) . '%']))
            ->with('category:id,name')
            ->orderBy('name')
            ->limit(100)
            ->get(['id', 'category_id', 'name', 'description', 'image_url', 'base_price']);

        $settings = \Illuminate\Support\Facades\DB::table('storefront_settings')->where('company_id', $company->id)->first();

        return response()->json([
            'settings' => $settings,
            'categories' => CategoryModel::where('company_id', $company->id)
                ->whereHas('products', fn ($products) => $products
                    ->where('is_published', true)
                    ->where('product_type', 'FinishedGood')
                    ->whereHas('variants.stockLevels', fn ($levels) => $levels->whereRaw('quantity_on_hand > quantity_reserved')))
                ->orderBy('name')
                ->get(['id', 'name']),
            'products' => $products,
        ]);
    }

    /**
     * List published products for the web store
     */
    public function index(Request $request)
    {
        $query = ProductModel::where('is_published', true)
            ->where('product_type', 'FinishedGood')
            ->whereHas('variants.stockLevels', fn ($levels) => $levels->whereRaw('quantity_on_hand > quantity_reserved'));

        if ($request->has('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $products = $query->with(['category', 'brand'])->paginate(15);
        return response()->json($products);
    }

    /**
     * Get a single product details
     */
    public function show($id)
    {
        $product = ProductModel::with(['category', 'brand', 'variants'])
            ->where('is_published', true)
            ->where('product_type', 'FinishedGood')
            ->whereHas('variants.stockLevels', fn ($levels) => $levels->whereRaw('quantity_on_hand > quantity_reserved'))
            ->findOrFail($id);
        return response()->json($product);
    }

    /**
     * Checkout - process the order and generate Libelula payment link
     */
    public function checkout(Request $request, \App\Modules\Sales\Application\UseCases\CreateSalesOrderUseCase $createSoUseCase)
    {
        // 1. Check Auth
        if (!auth('customer')->check()) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        
        $customerAuth = auth('customer')->user();
        $customer = $customerAuth->customer;

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:1',
        ]);

        // The customer company is the tenant boundary; prices always come from
        // the server-side catalogue, never from the cart in the browser.
        $companyId = $customerAuth->company_id;

        // 3. Prepare lines for Sales Order
        $lines = [];
        foreach ($validated['items'] as $item) {
            $product = ProductModel::query()
                ->with('variants')
                ->where('company_id', $companyId)
                ->where('is_published', true)
                ->findOrFail($item['product_id']);
            $variant = $product->variants->first(); // Take first variant
            
            if (!$variant) {
                return response()->json(['message' => 'El producto no tiene un SKU/Variante asociado.'], 400);
            }

            if ($product->base_price === null) {
                return response()->json(['message' => 'El producto no tiene un precio de venta configurado.'], 422);
            }

            $lines[] = [
                'variant_id' => $variant->id,
                'quantity' => $item['quantity'],
                'unit_price' => $product->base_price,
            ];
        }

        if (! $this->findFulfilmentWarehouse($companyId, $lines)) {
            return response()->json(['message' => 'No hay stock suficiente para completar el pedido.'], 422);
        }

        // 4. Create real Sales Order
        $salesOrder = \Illuminate\Support\Facades\DB::transaction(function () use ($createSoUseCase, $companyId, $customer, $lines) {
            return $createSoUseCase->execute(
                $companyId,
                $customer->id,
                'BOB',
                $lines
            );
        });
        SalesOrderModel::where('id', $salesOrder->getId())->update(['source' => 'web']);

        // 5. Connect to Libelula (Mock integration)
        $paymentId = 'LIB-' . strtoupper(uniqid());
        $checkoutUrl = url('/tienda/success?order_id=' . $salesOrder->getId());

        return response()->json([
            'message' => 'Pedido procesado correctamente.',
            'order_id' => $salesOrder->getId(),
            'payment_url' => $checkoutUrl,
            'payment_id' => $paymentId
        ], 201);
    }

    /** Shipping is coordinated manually for now, so it is explicitly zero. */
    public function shippingQuote(Request $request)
    {
        $request->validate(['items' => 'sometimes|array']);

        return response()->json([
            'amount' => 0,
            'currency' => 'BOB',
            'message' => 'El costo de envÃ­o se coordina al confirmar el pedido.',
        ]);
    }

    /**
     * Webhook for Libelula success payment
     */
    public function libelulaWebhook(Request $request, \App\Modules\Sales\Application\UseCases\ConfirmSalesOrderUseCase $confirmSoUseCase)
    {
        // Mock webhook that would be called by Libelula
        $orderId = $request->input('order_id');
        $order = $orderId ? SalesOrderModel::with('lines')->find($orderId) : null;
        $warehouse = $order ? $this->findFulfilmentWarehouse($order->company_id, $order->lines->map(fn ($line) => [
            'variant_id' => $line->variant_id,
            'quantity' => (float) $line->quantity_ordered,
        ])->all()) : null;

        if ($warehouse && $order) {
            \Illuminate\Support\Facades\DB::transaction(function () use ($confirmSoUseCase, $orderId, $warehouse) {
                $confirmSoUseCase->execute($orderId, $warehouse->id);
            });
        }

        if (! $order || ! $warehouse) {
            return response()->json(['message' => 'Pedido o stock no disponible para confirmar.'], 422);
        }

        return response()->json(['message' => 'Order confirmed via Webhook']);
    }

    /** Finds one company warehouse that can fulfil every line in a web order. */
    private function findFulfilmentWarehouse(string $companyId, array $lines): ?WarehouseModel
    {
        return WarehouseModel::whereHas('branch', fn ($branch) => $branch->where('company_id', $companyId))
            ->get()
            ->first(function (WarehouseModel $warehouse) use ($lines): bool {
                foreach ($lines as $line) {
                    $level = StockLevelModel::where('warehouse_id', $warehouse->id)
                        ->where('variant_id', $line['variant_id'])
                        ->first();
                    if (! $level || (float) $level->quantity_on_hand - (float) $level->quantity_reserved < (float) $line['quantity']) {
                        return false;
                    }
                }
                return true;
            });
    }
}
