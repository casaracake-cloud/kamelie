<?php

namespace App\Modules\Loyalty\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyProgramModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyRuleModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyAccountModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyTransactionModel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Str;

class LoyaltyAdminController extends Controller
{
    /**
     * Show Loyalty Program Settings (Base configuration and Tiers)
     */
    public function settings(Request $request)
    {
        $companyId = $request->user()->user->company_id;
        
        $program = LoyaltyProgramModel::where('company_id', $companyId)->first();
        
        if (!$program) {
            // Create default program if none exists
            $program = LoyaltyProgramModel::create([
                'id' => Str::uuid()->toString(),
                'company_id' => $companyId,
                'name' => 'Kamelie Rewards',
                'default_points_per_dollar' => 1.00,
                'redemption_rate' => 0.01,
                'is_active' => true,
                'tiers' => [
                    ['name' => 'Bronce', 'min_points' => 0, 'multiplier' => 1.0],
                    ['name' => 'Plata', 'min_points' => 1000, 'multiplier' => 1.2],
                    ['name' => 'Oro', 'min_points' => 5000, 'multiplier' => 1.5],
                    ['name' => 'VIP', 'min_points' => 10000, 'multiplier' => 2.0],
                ]
            ]);
        }

        return Inertia::render('Loyalty/Settings', [
            'program' => $program
        ]);
    }

    /**
     * Update Loyalty Program Settings
     */
    public function updateSettings(Request $request)
    {
        $companyId = $request->user()->user->company_id;
        $program = LoyaltyProgramModel::where('company_id', $companyId)->firstOrFail();

        $request->validate([
            'default_points_per_dollar' => 'required|numeric|min:0',
            'redemption_rate' => 'required|numeric|min:0',
            'tiers' => 'required|array',
            'is_active' => 'boolean'
        ]);

        $program->update([
            'default_points_per_dollar' => $request->default_points_per_dollar,
            'redemption_rate' => $request->redemption_rate,
            'tiers' => $request->tiers,
            'is_active' => $request->is_active ?? true
        ]);

        return redirect()->back();
    }

    /**
     * Show Custom Rules
     */
    public function rules(Request $request)
    {
        $companyId = $request->user()->user->company_id;
        $program = LoyaltyProgramModel::where('company_id', $companyId)->first();
        
        $rules = [];
        if ($program) {
            $rules = LoyaltyRuleModel::where('program_id', $program->id)->orderBy('priority', 'desc')->get();
        }

        return Inertia::render('Loyalty/Rules', [
            'program' => $program,
            'rules' => $rules
        ]);
    }

    /**
     * Store Custom Rule
     */
    public function storeRule(Request $request)
    {
        $request->validate([
            'program_id' => 'required|exists:loyalty_programs,id',
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'multiplier' => 'nullable|numeric',
            'bonus_points' => 'nullable|numeric',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after_or_equal:starts_at'
        ]);

        LoyaltyRuleModel::create([
            'id' => Str::uuid()->toString(),
            'program_id' => $request->program_id,
            'name' => $request->name,
            'type' => $request->type, // e.g., 'global_multiplier', 'seasonal'
            'multiplier' => $request->multiplier ?? 1.0,
            'bonus_points' => $request->bonus_points ?? 0.0,
            'starts_at' => $request->starts_at,
            'ends_at' => $request->ends_at,
            'priority' => 0,
            'is_active' => true
        ]);

        return redirect()->back();
    }

    /**
     * Delete Custom Rule
     */
    public function destroyRule($id)
    {
        LoyaltyRuleModel::findOrFail($id)->delete();
        return redirect()->back();
    }

    /**
     * Show Loyalty Accounts
     */
    public function accounts(Request $request)
    {
        $companyId = $request->user()->user->company_id;
        
        $accounts = LoyaltyAccountModel::with('customer')
            ->whereHas('customer', function($q) use ($companyId) {
                $q->where('company_id', $companyId);
            })
            ->orderByDesc('points_balance')
            ->paginate(15);

        return Inertia::render('Loyalty/Accounts', [
            'accounts' => $accounts
        ]);
    }

    /**
     * Adjust Points Manually
     */
    public function adjustPoints(Request $request, $accountId)
    {
        $request->validate([
            'points' => 'required|numeric',
            'description' => 'required|string'
        ]);

        $account = LoyaltyAccountModel::findOrFail($accountId);
        $points = (float) $request->points;
        
        $newBalance = $account->points_balance + $points;
        $newLifetime = $points > 0 ? $account->lifetime_points + $points : $account->lifetime_points;

        // Check for tier upgrade
        $program = LoyaltyProgramModel::find($account->program_id);
        $newTier = $account->tier;
        
        if ($program && $points > 0) {
            foreach(array_reverse($program->tiers) as $tier) {
                if ($newLifetime >= $tier['min_points']) {
                    $newTier = $tier['name'];
                    break;
                }
            }
        }

        $account->update([
            'points_balance' => $newBalance,
            'lifetime_points' => $newLifetime,
            'tier' => $newTier
        ]);

        LoyaltyTransactionModel::create([
            'id' => Str::uuid()->toString(),
            'account_id' => $account->id,
            'type' => $points > 0 ? 'Manual Addition' : 'Manual Deduction',
            'points' => $points,
            'balance_after' => $newBalance,
            'description' => $request->description,
            'created_by' => $request->user()->id
        ]);

        return redirect()->back();
    }

    /** Redeem customer points at the counter without allowing a negative balance. */
    public function redeemPoints(Request $request, $accountId)
    {
        $request->validate([
            'points' => 'required|numeric|gt:0',
            'description' => 'required|string|max:255',
        ]);

        $companyId = $request->user()->user->company_id;
        $account = LoyaltyAccountModel::where('id', $accountId)
            ->whereHas('customer', fn ($customer) => $customer->where('company_id', $companyId))
            ->firstOrFail();

        $points = (float) $request->points;
        if ((float) $account->points_balance < $points) {
            return back()->withErrors(['points' => 'El cliente no tiene suficientes puntos para este canje.']);
        }

        $newBalance = (float) $account->points_balance - $points;
        $account->update(['points_balance' => $newBalance]);

        LoyaltyTransactionModel::create([
            'id' => Str::uuid()->toString(),
            'account_id' => $account->id,
            'type' => 'Redemption',
            'points' => -$points,
            'balance_after' => $newBalance,
            'description' => $request->description,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Puntos canjeados correctamente.');
    }
}
