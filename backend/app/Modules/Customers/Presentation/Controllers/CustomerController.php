<?php

namespace App\Modules\Customers\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customers\Application\UseCases\CreateCustomerUseCase;
use App\Modules\Customers\Presentation\Requests\CreateCustomerRequest;
use App\Modules\Customers\Infrastructure\Models\CustomerModel;
use Illuminate\Http\Request;
use Inertia\Inertia;

class CustomerController extends Controller
{
    public function __construct(private CreateCustomerUseCase $useCase) {}

    /**
     * Display the customer directory (Inertia page with data).
     */
    public function index(Request $request)
    {
        $identity = $request->user();
        $user = $identity->user;
        $companyId = $user->company_id;

        $query = CustomerModel::where('company_id', $companyId);

        // Search filter
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->where('name', 'ilike', "%{$search}%")
                  ->orWhere('code', 'ilike', "%{$search}%")
                  ->orWhere('phone', 'ilike', "%{$search}%")
                  ->orWhere('email', 'ilike', "%{$search}%")
                  ->orWhere('tax_id', 'ilike', "%{$search}%");
            });
        }

        // Status filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Type filter
        if ($type = $request->input('type')) {
            $query->where('type', $type);
        }

        $customers = $query->with('loyaltyAccount.transactions')->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return Inertia::render('Customers/Index', [
            'customers' => $customers,
            'filters' => [
                'search' => $request->input('search', ''),
                'status' => $request->input('status', ''),
                'type' => $request->input('type', ''),
            ],
            'openCreate' => $request->boolean('create'),
        ]);
    }

    /**
     * Store a new customer.
     */
    public function store(CreateCustomerRequest $request)
    {
        try {
            $identity = $request->user();
            $user = $identity->user;
            $userId = $identity->id;
            $companyId = $user->company_id;

            $entity = $this->useCase->execute(
                $companyId,
                $request->name,
                $request->tax_id ?? '',
                $userId,
                $request->email,
                $request->phone,
                $request->address,
                $request->type ?? 'Individual'
            );

            return redirect()->route('customers.index')->with('success', 'Cliente creado exitosamente');
        } catch (\Exception $e) {
            return back()->withErrors(['message' => $e->getMessage()]);
        }
    }

    /**
     * Update an existing customer.
     */
    public function update(Request $request, string $id)
    {
        $identity = $request->user();
        $user = $identity->user;

        $customer = CustomerModel::where('id', $id)
            ->where('company_id', $user->company_id)
            ->firstOrFail();

        $customer->update($request->only(['name', 'tax_id', 'email', 'phone', 'address', 'type']));

        return redirect()->route('customers.index')->with('success', 'Cliente actualizado');
    }

    /**
     * Toggle customer status (Active/Inactive).
     */
    public function toggleStatus(Request $request, string $id)
    {
        $identity = $request->user();
        $user = $identity->user;

        $customer = CustomerModel::where('id', $id)
            ->where('company_id', $user->company_id)
            ->firstOrFail();

        $customer->status = $customer->status === 'Active' ? 'Inactive' : 'Active';
        $customer->save();

        return redirect()->route('customers.index')->with('success', 'Estado actualizado');
    }

    /**
     * Soft-delete a customer.
     */
    public function destroy(Request $request, string $id)
    {
        $identity = $request->user();
        $user = $identity->user;

        $customer = CustomerModel::where('id', $id)
            ->where('company_id', $user->company_id)
            ->firstOrFail();

        $customer->deleted_by = $identity->id;
        $customer->save();
        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Cliente eliminado');
    }

    /**
     * Search customers for POS
     */
    public function searchPos(Request $request)
    {
        $identity = $request->user();
        $user = $identity->user;
        
        $query = CustomerModel::where('company_id', $user->company_id)
            ->where('status', 'Active');
        
        if ($search = $request->input('q')) {
            $term = '%' . mb_strtolower($search) . '%';
            $query->where(function($q) use ($term) {
                $q->whereRaw('LOWER(name) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(email) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(phone) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(tax_id) LIKE ?', [$term])
                  ->orWhereRaw('LOWER(code) LIKE ?', [$term]);
            });
        }
        
        return response()->json(
            $query->with('loyaltyAccount:id,customer_id,points_balance,tier')
                ->orderBy('name')
                ->limit(8)
                ->get(['id', 'name', 'code', 'phone', 'email'])
        );
    }
}
