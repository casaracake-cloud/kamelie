<?php
namespace App\Modules\POS\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\POS\Infrastructure\Models\PosTicketModel;
use App\Modules\POS\Infrastructure\Models\PosTicketLineModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PosController extends Controller
{
    public function getProducts(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;

        // The POS needs the same available quantity that inventory uses. The
        // value is aggregated by finished product because the POS sells the
        // default variant of each product.
        $stockByProduct = DB::table('stock_levels as stock_levels')
            ->join('variants as stock_variants', 'stock_levels.variant_id', '=', 'stock_variants.id')
            ->join('warehouses as stock_warehouses', 'stock_levels.warehouse_id', '=', 'stock_warehouses.id')
            ->join('branches as stock_branches', 'stock_warehouses.branch_id', '=', 'stock_branches.id')
            ->where('stock_branches.company_id', $companyId)
            ->groupBy('stock_variants.product_id')
            ->selectRaw('stock_variants.product_id, SUM(stock_levels.quantity_on_hand - stock_levels.quantity_reserved) as available_stock');

        $products = DB::table('products')
            ->leftJoin('variants', 'products.id', '=', 'variants.product_id')
            ->leftJoinSub($stockByProduct, 'product_stock', function ($join) {
                $join->on('products.id', '=', 'product_stock.product_id');
            })
            ->select(
                'products.id as product_id',
                'products.name',
                'variants.id as variant_id',
                'products.base_price as price',
                'products.sales_fulfillment',
                'variants.sku',
                DB::raw("CASE WHEN products.sales_fulfillment = 'made_to_order' THEN NULL ELSE COALESCE(product_stock.available_stock, 0) END as available_stock")
            )
            ->where('products.company_id', $companyId)
            ->where('products.product_type', 'FinishedGood')
            ->limit(50)
            ->get();
            
        return response()->json($products);
    }

    /** Orders created in the online store that still need store fulfilment. */
    public function getWebOrders(Request $request)
    {
        $companyId = $request->attributes->get('tenantUser')->company_id;
        $orders = \App\Modules\Sales\Infrastructure\Models\SalesOrderModel::with(['customer', 'lines.variant.product'])
            ->where('company_id', $companyId)
            ->where('source', 'web')
            ->whereIn('status', ['Draft', 'Confirmed', 'PartiallyShipped'])
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'count' => $orders->count(),
            'orders' => $orders,
        ]);
    }

    public function createTicket(Request $request)
    {
        $data = $request->validate([
            'session_id' => 'required|uuid',
            'lines' => 'required|array',
            'lines.*.product_id' => 'nullable|uuid|exists:products,id',
            'lines.*.quantity' => 'required|integer|min:1',
            'lines.*.is_extra' => 'nullable|boolean',
            'lines.*.name' => 'nullable|string|max:120',
            'lines.*.unit_price' => 'nullable|numeric|min:0.01',
            'payment_method' => 'required|string',
            'sales_channel' => 'required|string',
            'advertising_source' => 'nullable|string',
            'cash_received' => 'nullable|numeric|min:0',
            'mixed_cash_amount' => 'nullable|numeric|min:0',
            'mixed_qr_amount' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|uuid',
            'customer_phone' => 'nullable|string',
            'accumulate_points' => 'nullable|boolean'
        ]);

        $tenant = $request->attributes->get('tenantUser');
        $ticket = DB::transaction(function () use ($data, $tenant) {
            $session = DB::table('cash_sessions')->where('id', $data['session_id'])->first();
            if (!$session || $session->company_id !== $tenant->company_id) {
                throw new \Exception('Cash session not found');
            }

            // A customer selected in the POS is identified by its immutable ID.
            // The phone fallback preserves compatibility with older POS requests.
            $customerId = null;
            if (!empty($data['customer_id'])) {
                $customer = DB::table('customers')
                    ->where('id', $data['customer_id'])
                    ->where('company_id', $session->company_id)
                    ->where('status', 'Active')
                    ->first();
                if ($customer) {
                    $customerId = $customer->id;
                }
            } elseif (!empty($data['customer_phone'])) {
                $customer = DB::table('customers')->where('phone', $data['customer_phone'])->where('company_id', $session->company_id)->first();
                if ($customer) {
                    $customerId = $customer->id;
                }
            }
            
            $totalAmount = 0;
            $ticketLines = [];
            foreach ($data['lines'] as $line) {
                $isExtra = (bool) ($line['is_extra'] ?? false);
                if ($isExtra) {
                    $extraName = trim((string) ($line['name'] ?? ''));
                    $extraPrice = (float) ($line['unit_price'] ?? 0);
                    if ($extraName === '' || $extraPrice <= 0) {
                        throw new \DomainException('Cada venta extra necesita una descripción y un precio válido.');
                    }

                    $subtotal = $extraPrice * $line['quantity'];
                    $totalAmount += $subtotal;
                    $ticketLines[] = [
                        'id' => Str::uuid()->toString(),
                        'product_id' => null,
                        'variant_id' => null,
                        'product_name' => $extraName,
                        'quantity' => $line['quantity'],
                        'unit_price' => $extraPrice,
                        'subtotal' => $subtotal,
                        'sales_fulfillment' => 'extra',
                    ];
                    continue;
                }

                if (empty($line['product_id'])) {
                    throw new \DomainException('Selecciona un producto para cada línea de venta.');
                }

                // Fetch product price (simplified for prototype)
                $product = DB::table('products')->where('id', $line['product_id'])->where('company_id', $session->company_id)->where('product_type', 'FinishedGood')->first();
                if (! $product) {
                    throw new \DomainException('El producto no está disponible para esta empresa.');
                }
                $price = $product ? $product->base_price : 10;
                $subtotal = $price * $line['quantity'];
                $totalAmount += $subtotal;
                $ticketLines[] = [
                    'id' => Str::uuid()->toString(),
                    'product_id' => $line['product_id'],
                    'variant_id' => DB::table('variants')->where('product_id', $line['product_id'])->value('id'),
                    'product_name' => $product ? $product->name : 'Producto',
                    'quantity' => $line['quantity'],
                    'unit_price' => $price,
                    'subtotal' => $subtotal,
                    'sales_fulfillment' => $product->sales_fulfillment ?? 'stocked',
                ];
            }

            $cashReceived = null;
            $changeDue = 0;
            if ($data['payment_method'] === 'Cash') {
                $cashReceived = round((float) ($data['cash_received'] ?? 0), 2);
                if ($cashReceived + 0.001 < $totalAmount) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'cash_received' => 'El efectivo recibido debe ser igual o mayor al total de la venta.',
                    ]);
                }
                $changeDue = round($cashReceived - $totalAmount, 2);
            }

            $ticket = PosTicketModel::create([
                'company_id' => $session->company_id,
                'branch_id' => $session->branch_id,
                'vendor_id' => $session->opened_by,
                'cash_session_id' => $session->id,
                'customer_id' => $customerId,
                'ticket_number' => 'TK-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6)),
                'status' => 'Completed',
                'payment_method' => $data['payment_method'],
                'total_amount' => $totalAmount,
                'sales_channel' => $data['sales_channel'],
                'advertising_source' => $data['advertising_source'] ?? null,
                'cash_received' => $cashReceived,
                'change_due' => $changeDue,
                'mixed_cash_amount' => $data['mixed_cash_amount'] ?? 0,
                'mixed_qr_amount' => $data['mixed_qr_amount'] ?? 0
            ]);

            foreach ($ticketLines as $tLine) {
                $tLine['pos_ticket_id'] = $ticket->id;
                PosTicketLineModel::create($tLine);

                // Las ventas extra se cobran y quedan en el ticket, pero no son
                // productos de catálogo: no modifican existencias ni recetas.
                if (empty($tLine['product_id'])) {
                    continue;
                }

                // --- DEDUCCIÓN AUTOMÁTICA DE STOCK (Opción A) ---
                $product = DB::table('products')->where('id', $tLine['product_id'])->first();
                $variant = DB::table('variants')->where('product_id', $tLine['product_id'])->first();
                $warehouse = DB::table('warehouses')->where('branch_id', $session->branch_id)->first();

                if (! $warehouse) {
                    throw new \DomainException('La sucursal de la caja no tiene un almacén configurado.');
                }

                if ($product && $variant && $product->company_id === $session->company_id) {
                    $issueStock = app(\App\Modules\Inventory\Application\UseCases\IssueStockUseCase::class);
                    
                    if (($product->sales_fulfillment ?? 'stocked') === 'made_to_order') {
                        // Bebidas preparadas al momento: no llevan stock de producto final.
                        // Cada cobro descuenta sus insumos usando una receta VENTA_DIRECTA activa.
                        $recipe = DB::table('bill_of_materials')
                            ->where('product_id', $product->id)
                            ->where('status', \App\Modules\Production\Domain\ValueObjects\BomStatus::ACTIVE)
                            ->where('reference', 'like', 'VENTA_DIRECTA:%')
                            ->first();
                        if (!$recipe) {
                            throw new \DomainException("{$product->name} no tiene una receta activa de venta directa.");
                        }

                        $ingredients = DB::table('bom_components')->where('bom_id', $recipe->id)->get();
                        if ($ingredients->isEmpty()) {
                            throw new \DomainException("La receta de {$product->name} no tiene insumos.");
                        }
                        foreach ($ingredients as $ingredient) {
                            $ingVariant = DB::table('variants')->where('product_id', $ingredient->product_id)->orderBy('created_at')->first();
                            if (!$ingVariant) {
                                throw new \DomainException('Uno de los insumos de la bebida no tiene variante de inventario.');
                            }
                            $qtyToDeduct = (float) $ingredient->quantity * (float) $tLine['quantity'];
                            try {
                                $issueStock->execute(
                                    $warehouse->id,
                                    $ingVariant->id,
                                    $qtyToDeduct,
                                    \App\Modules\Inventory\Domain\ValueObjects\MovementType::SALE_ISSUE,
                                    'pos_ticket',
                                    $ticket->id,
                                    $ticket->ticket_number
                                );
                            } catch (\Exception $e) {
                                throw new \DomainException("No se pudo preparar {$product->name}: falta stock de insumos. " . $e->getMessage(), 0, $e);
                            }
                        }
                    } else {
                        // Producto listo: el POS descuenta solamente el stock de venta.
                        try {
                            $issueStock->execute(
                                $warehouse->id,
                                $variant->id,
                                $tLine['quantity'],
                                \App\Modules\Inventory\Domain\ValueObjects\MovementType::SALE_ISSUE,
                                'pos_ticket',
                                $ticket->id,
                                $ticket->ticket_number
                            );
                        } catch (\Exception $e) {
                            throw new \DomainException('No se pudo descontar el producto vendido: ' . $e->getMessage(), 0, $e);
                        }
                    }
                }
            }

            // Register Cash Movements
            $vendorId = $session->opened_by;

            if ($data['payment_method'] === 'Cash') {
                DB::table('cash_movements')->insert([
                    'id' => Str::uuid()->toString(),
                    'cash_session_id' => $session->id,
                    'movement_type' => 'income',
                    'amount' => $totalAmount,
                    'payment_method' => 'Cash',
                    'reference_type' => 'pos_ticket',
                    'reference_id' => $ticket->id,
                    'reference_number' => $ticket->ticket_number,
                    'notes' => 'Venta en Efectivo',
                    'created_by' => $vendorId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else if ($data['payment_method'] === 'Mixed' && $data['mixed_cash_amount'] > 0) {
                DB::table('cash_movements')->insert([
                    'id' => Str::uuid()->toString(),
                    'cash_session_id' => $session->id,
                    'movement_type' => 'income',
                    'amount' => $data['mixed_cash_amount'],
                    'payment_method' => 'Cash',
                    'reference_type' => 'pos_ticket',
                    'reference_id' => $ticket->id,
                    'reference_number' => $ticket->ticket_number,
                    'notes' => 'Venta Mixta (Parte en Efectivo)',
                    'created_by' => $vendorId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Update cash session balance based on cash received
            $cashReceived = $data['payment_method'] === 'Cash' ? $totalAmount : ($data['payment_method'] === 'Mixed' ? $data['mixed_cash_amount'] : 0);
            if ($cashReceived > 0) {
                DB::table('cash_sessions')
                    ->where('id', $session->id)
                    ->increment('closing_balance', $cashReceived);
            }

            // Loyalty Points Accumulation
            if ($customerId && !empty($data['accumulate_points'])) {
                $program = DB::table('loyalty_programs')->where('company_id', $session->company_id)->first();
                if ($program && $program->is_active) {
                    $pointsEarned = $totalAmount * $program->default_points_per_dollar;
                    
                    // Ensure account exists
                    $account = DB::table('loyalty_accounts')->where('customer_id', $customerId)->where('program_id', $program->id)->first();
                    if (!$account) {
                        $accountId = Str::uuid()->toString();
                        DB::table('loyalty_accounts')->insert([
                            'id' => $accountId,
                            'customer_id' => $customerId,
                            'program_id' => $program->id,
                            'points_balance' => 0,
                            'lifetime_points' => 0,
                            'tier' => 'Bronce',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    } else {
                        $accountId = $account->id;
                    }

                    // Update Balance
                    DB::table('loyalty_accounts')->where('id', $accountId)->update([
                        'points_balance' => DB::raw("points_balance + {$pointsEarned}"),
                        'lifetime_points' => DB::raw("lifetime_points + {$pointsEarned}"),
                        'updated_at' => now(),
                    ]);

                    // Record Transaction
                    DB::table('loyalty_transactions')->insert([
                        'id' => Str::uuid()->toString(),
                        'account_id' => $accountId,
                        'type' => 'earn',
                        'points' => $pointsEarned,
                        'balance_after' => ($account ? $account->points_balance : 0) + $pointsEarned,
                        'description' => 'Puntos por compra ' . $ticket->ticket_number,
                        'order_id' => $ticket->id,
                        'created_by' => $vendorId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            return $ticket;
        });

        return response()->json([
            'message' => 'Ticket created successfully',
            'ticket_id' => $ticket->id,
            'cash_received' => $ticket->cash_received,
            'change_due' => $ticket->change_due,
        ]);
    }

    public function getTickets(Request $request)
    {
        $tickets = PosTicketModel::with('lines')
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();
        return response()->json($tickets);
    }

    public function voidTicket(Request $request, $id)
    {
        $ticket = PosTicketModel::findOrFail($id);
        if ($ticket->status === 'Voided') {
            return response()->json(['message' => 'Ticket already voided'], 400);
        }

        DB::transaction(function () use ($ticket) {
            $ticket->status = 'Voided';
            $ticket->save();

            // Reverse cash movement
            if ($ticket->payment_method === 'Cash' || ($ticket->payment_method === 'Mixed' && $ticket->mixed_cash_amount > 0)) {
                $amountToReverse = $ticket->payment_method === 'Cash' ? $ticket->total_amount : $ticket->mixed_cash_amount;
                
                DB::table('cash_movements')->insert([
                    'id' => Str::uuid()->toString(),
                    'cash_session_id' => $ticket->cash_session_id,
                    'movement_type' => 'expense', // Reversing income
                    'amount' => $amountToReverse,
                    'payment_method' => 'Cash',
                    'reference_type' => 'pos_ticket_void',
                    'reference_id' => $ticket->id,
                    'reference_number' => $ticket->ticket_number,
                    'notes' => 'Anulación de Venta',
                    'created_by' => $ticket->vendor_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Reduce closing balance
                DB::table('cash_sessions')
                    ->where('id', $ticket->cash_session_id)
                    ->decrement('closing_balance', $amountToReverse);
            }
            
            $movements = \App\Modules\Inventory\Infrastructure\Models\StockMovementModel::query()
                ->where('reference_type', 'pos_ticket')
                ->where('reference_id', $ticket->id)
                ->get();
            $receiveStock = app(\App\Modules\Inventory\Application\UseCases\ReceiveStockUseCase::class);
            foreach ($movements as $movement) {
                $receiveStock->execute(
                    $movement->warehouse_id,
                    $movement->variant_id,
                    abs((float) $movement->quantity),
                    (float) $movement->unit_cost,
                    \App\Modules\Inventory\Domain\ValueObjects\MovementType::RETURN_FROM_CUSTOMER,
                    'pos_ticket_void',
                    $ticket->id,
                    $ticket->ticket_number
                );
            }
        });

        return response()->json(['message' => 'Ticket voided successfully']);
    }

    public function addItems(Request $request, $id)
    {
        $data = $request->validate([
            'lines' => 'required|array',
            'lines.*.product_id' => 'required|uuid',
            'lines.*.quantity' => 'required|integer|min:1',
        ]);

        $ticket = PosTicketModel::findOrFail($id);
        if ($ticket->status === 'Voided') {
            return response()->json(['message' => 'Cannot add items to a voided ticket'], 400);
        }

        DB::transaction(function () use ($ticket, $data) {
            $addedAmount = 0;
            foreach ($data['lines'] as $line) {
                $product = DB::table('products')->where('id', $line['product_id'])->first();
                $price = $product ? $product->base_price : 10;
                $subtotal = $price * $line['quantity'];
                $addedAmount += $subtotal;
                
                PosTicketLineModel::create([
                    'id' => Str::uuid()->toString(),
                    'pos_ticket_id' => $ticket->id,
                    'product_id' => $line['product_id'],
                    'product_name' => $product ? $product->name : 'Producto',
                    'quantity' => $line['quantity'],
                    'unit_price' => $price,
                    'subtotal' => $subtotal
                ]);
            }

            $ticket->total_amount += $addedAmount;
            if ($ticket->payment_method === 'Cash') {
                // If it was cash, we just assume they paid the difference in cash
                DB::table('cash_movements')->insert([
                    'id' => Str::uuid()->toString(),
                    'cash_session_id' => $ticket->cash_session_id,
                    'movement_type' => 'income',
                    'amount' => $addedAmount,
                    'payment_method' => 'Cash',
                    'reference_type' => 'pos_ticket_addition',
                    'reference_id' => $ticket->id,
                    'reference_number' => $ticket->ticket_number,
                    'notes' => 'Adición a Venta en Efectivo',
                    'created_by' => $ticket->vendor_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('cash_sessions')
                    ->where('id', $ticket->cash_session_id)
                    ->increment('closing_balance', $addedAmount);
            }
            $ticket->save();
        });

        return response()->json(['message' => 'Items added successfully', 'ticket_id' => $ticket->id]);
    }
}
