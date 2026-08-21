<?php

namespace App\Modules\CustomerPortal\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CustomerPortal\Infrastructure\Models\CustomerAuthModel;
use App\Modules\Customers\Infrastructure\Models\CustomerModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyAccountModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyProgramModel;
use App\Modules\Users\Infrastructure\Models\UserModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class CustomerPortalController extends Controller
{
    /**
     * Show registration page.
     */
    public function showRegister()
    {
        return Inertia::render('CustomerPortal/Register');
    }

    /**
     * Handle customer self-registration.
     */
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:customer_auth,email',
            'password' => 'required|string|min:6|confirmed',
            'phone' => 'nullable|string|max:50',
            'birthday' => 'nullable|date',
        ]);

        // Find the default company (for now, first company available)
        // In production, this would come from the URL subdomain or QR code
        $company = \App\Modules\Organization\Infrastructure\Models\CompanyModel::first();
        if (!$company) {
            return back()->withErrors(['message' => 'No hay empresa configurada']);
        }

        // Generate a unique customer code
        $lastCustomer = CustomerModel::where('company_id', $company->id)
                                    ->orderBy('code', 'desc')
                                    ->first();
                                    
        $lastNumber = 0;
        if ($lastCustomer && preg_match('/CUS-(\d+)/', $lastCustomer->code, $matches)) {
            $lastNumber = (int) $matches[1];
        }
        
        $code = 'CUS-' . str_pad((string)($lastNumber + 1), 6, '0', STR_PAD_LEFT);

        // Create the customer record
        $customerId = Str::uuid()->toString();
        CustomerModel::create([
            'id' => $customerId,
            'company_id' => $company->id,
            'code' => $code,
            'name' => $request->name,
            'tax_id' => '',
            'email' => $request->email,
            'phone' => $request->phone,
            'type' => 'Individual',
            'status' => 'Active',
        ]);

        // Create the auth record
        $authId = Str::uuid()->toString();
        CustomerAuthModel::create([
            'id' => $authId,
            'customer_id' => $customerId,
            'company_id' => $company->id,
            'email' => $request->email,
            'password_hash' => Hash::make($request->password),
            'phone' => $request->phone,
            'birthday' => $request->birthday,
        ]);

        // Create loyalty account if a program exists
        $program = LoyaltyProgramModel::where('company_id', $company->id)->where('is_active', true)->first();
        if ($program) {
            LoyaltyAccountModel::create([
                'id' => Str::uuid()->toString(),
                'customer_id' => $customerId,
                'program_id' => $program->id,
                'points_balance' => 0,
                'lifetime_points' => 0,
                'tier' => 'Bronce',
            ]);
        }

        // Auto-login the customer
        Auth::guard('customer')->login(CustomerAuthModel::find($authId));

        return redirect('/mi-cuenta');
    }

    /**
     * Show login page.
     */
    public function showLogin()
    {
        return Inertia::render('CustomerPortal/Login');
    }

    /**
     * Handle customer login.
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $customerAuth = CustomerAuthModel::where('email', $request->email)->first();

        if (!$customerAuth || !Hash::check($request->password, $customerAuth->password_hash)) {
            return back()->withErrors(['email' => 'Credenciales incorrectas']);
        }

        Auth::guard('customer')->login($customerAuth, $request->boolean('remember'));

        return redirect('/mi-cuenta');
    }

    /**
     * Customer dashboard (Mi Cuenta).
     */
    public function dashboard(Request $request)
    {
        $customerAuth = Auth::guard('customer')->user();
        $customer = $customerAuth->customer;

        // Load loyalty account
        $loyaltyAccount = LoyaltyAccountModel::where('customer_id', $customer->id)->first();
        $transactions = $loyaltyAccount
            ? $loyaltyAccount->transactions()->limit(10)->get()
            : collect([]);

        // Load program info for tier progress
        $program = $loyaltyAccount ? $loyaltyAccount->program : null;
        $tiers = $program ? $program->tiers : [];

        // Calculate next tier
        $currentTier = $loyaltyAccount ? $loyaltyAccount->tier : 'Bronce';
        $lifetimePoints = $loyaltyAccount ? $loyaltyAccount->lifetime_points : 0;
        $nextTier = null;
        foreach ($tiers as $tier) {
            if ($tier['min_points'] > $lifetimePoints) {
                $nextTier = $tier;
                break;
            }
        }

        return Inertia::render('CustomerPortal/Dashboard', [
            'customer' => $customer,
            'loyalty' => [
                'balance' => $loyaltyAccount ? $loyaltyAccount->points_balance : 0,
                'lifetime' => $lifetimePoints,
                'tier' => $currentTier,
                'nextTier' => $nextTier,
                'transactions' => $transactions,
            ],
            'customerAuth' => [
                'email' => $customerAuth->email,
                'birthday' => $customerAuth->birthday,
            ],
        ]);
    }

    /**
     * Logout customer.
     */
    public function logout()
    {
        Auth::guard('customer')->logout();
        return redirect('/mi-cuenta/login');
    }
}
