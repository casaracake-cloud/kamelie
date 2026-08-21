<?php

namespace App\Modules\Purchasing\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchasing\Application\UseCases\CreatePurchaseOrderUseCase;
use App\Modules\Purchasing\Application\UseCases\IssuePurchaseOrderUseCase;
use App\Modules\Purchasing\Application\UseCases\CreatePurchaseReceiptUseCase;
use App\Modules\Purchasing\Application\UseCases\ConfirmPurchaseReceiptUseCase;
use App\Modules\Purchasing\Infrastructure\Models\PurchaseOrderModel;
use App\Modules\Purchasing\Infrastructure\Models\PurchaseReceiptModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchasingController extends Controller
{
    public function __construct(
        private CreatePurchaseOrderUseCase $createPoUseCase,
        private IssuePurchaseOrderUseCase $issuePoUseCase,
        private CreatePurchaseReceiptUseCase $createPrUseCase,
        private ConfirmPurchaseReceiptUseCase $confirmPrUseCase
    ) {}

    public function getOrders(Request $request)
    {
        $orders = PurchaseOrderModel::with('lines')->orderBy('created_at', 'desc')->paginate(20);
        return response()->json($orders);
    }

    public function getReceipts(Request $request)
    {
        $receipts = PurchaseReceiptModel::with('lines')->orderBy('created_at', 'desc')->paginate(20);
        return response()->json($receipts);
    }

    public function createOrder(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|uuid',
            'supplier_id' => 'required|uuid',
            'currency' => 'required|string|size:3',
            'lines' => 'required|array|min:1',
            'lines.*.variant_id' => 'required|uuid',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0'
        ]);

        $po = DB::transaction(function () use ($data) {
            return $this->createPoUseCase->execute(
                $data['company_id'],
                $data['supplier_id'],
                $data['currency'],
                $data['lines']
            );
        });

        return response()->json(['message' => 'Purchase Order created', 'id' => $po->getId()]);
    }

    public function issueOrder(string $id)
    {
        DB::transaction(function () use ($id) {
            $this->issuePoUseCase->execute($id);
        });

        return response()->json(['message' => 'Purchase Order issued']);
    }

    public function createReceipt(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|uuid',
            'purchase_order_id' => 'required|uuid',
            'warehouse_id' => 'required|uuid',
            'supplier_reference_doc' => 'nullable|string',
            'lines' => 'required|array|min:1',
            'lines.*.variant_id' => 'required|uuid',
            'lines.*.quantity' => 'required|numeric|min:0.01'
        ]);

        $pr = DB::transaction(function () use ($data) {
            return $this->createPrUseCase->execute(
                $data['company_id'],
                $data['purchase_order_id'],
                $data['warehouse_id'],
                $data['supplier_reference_doc'] ?? null,
                $data['lines']
            );
        });

        return response()->json(['message' => 'Purchase Receipt created', 'id' => $pr->getId()]);
    }

    public function confirmReceipt(string $id)
    {
        DB::transaction(function () use ($id) {
            $this->confirmPrUseCase->execute($id);
        });

        return response()->json(['message' => 'Purchase Receipt confirmed']);
    }
}
