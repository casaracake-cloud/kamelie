<?php

namespace App\Modules\Sales\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Application\UseCases\CreateSalesOrderUseCase;
use App\Modules\Sales\Application\UseCases\ConfirmSalesOrderUseCase;
use App\Modules\Sales\Application\UseCases\CancelSalesOrderUseCase;
use App\Modules\Sales\Application\UseCases\CreateSalesShipmentUseCase;
use App\Modules\Sales\Application\UseCases\ConfirmSalesShipmentUseCase;
use App\Modules\Sales\Infrastructure\Models\SalesOrderModel;
use App\Modules\Sales\Infrastructure\Models\SalesShipmentModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesController extends Controller
{
    public function __construct(
        private CreateSalesOrderUseCase $createSoUseCase,
        private ConfirmSalesOrderUseCase $confirmSoUseCase,
        private CancelSalesOrderUseCase $cancelSoUseCase,
        private CreateSalesShipmentUseCase $createShUseCase,
        private ConfirmSalesShipmentUseCase $confirmShUseCase
    ) {}

    public function getOrders(Request $request)
    {
        $orders = SalesOrderModel::with('lines')->orderBy('created_at', 'desc')->paginate(20);
        return response()->json($orders);
    }

    public function getShipments(Request $request)
    {
        $shipments = SalesShipmentModel::with('lines')->orderBy('created_at', 'desc')->paginate(20);
        return response()->json($shipments);
    }

    public function createOrder(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|uuid',
            'customer_id' => 'required|uuid',
            'currency' => 'required|string|size:3',
            'lines' => 'required|array|min:1',
            'lines.*.variant_id' => 'required|uuid',
            'lines.*.quantity' => 'required|numeric|min:0.01',
            'lines.*.unit_price' => 'required|numeric|min:0'
        ]);

        $so = DB::transaction(function () use ($data) {
            return $this->createSoUseCase->execute(
                $data['company_id'],
                $data['customer_id'],
                $data['currency'],
                $data['lines']
            );
        });

        return response()->json(['message' => 'Sales Order created', 'id' => $so->getId()]);
    }

    public function confirmOrder(Request $request, string $id)
    {
        $data = $request->validate([
            'warehouse_id' => 'required|uuid'
        ]);

        DB::transaction(function () use ($id, $data) {
            $this->confirmSoUseCase->execute($id, $data['warehouse_id']);
        });

        return response()->json(['message' => 'Sales Order confirmed and stock reserved']);
    }

    public function cancelOrder(string $id)
    {
        DB::transaction(function () use ($id) {
            $this->cancelSoUseCase->execute($id);
        });

        return response()->json(['message' => 'Sales Order cancelled']);
    }

    public function createShipment(Request $request)
    {
        $data = $request->validate([
            'company_id' => 'required|uuid',
            'sales_order_id' => 'required|uuid',
            'warehouse_id' => 'required|uuid',
            'lines' => 'required|array|min:1',
            'lines.*.variant_id' => 'required|uuid',
            'lines.*.quantity' => 'required|numeric|min:0.01'
        ]);

        $sh = DB::transaction(function () use ($data) {
            return $this->createShUseCase->execute(
                $data['company_id'],
                $data['sales_order_id'],
                $data['warehouse_id'],
                $data['lines']
            );
        });

        return response()->json(['message' => 'Sales Shipment created', 'id' => $sh->getId()]);
    }

    public function confirmShipment(string $id)
    {
        DB::transaction(function () use ($id) {
            $this->confirmShUseCase->execute($id);
        });

        return response()->json(['message' => 'Sales Shipment confirmed']);
    }
}
