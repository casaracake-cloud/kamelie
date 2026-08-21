<?php
namespace App\Modules\Loyalty\Infrastructure\Listeners;

use App\Modules\Loyalty\Infrastructure\Models\LoyaltyAccountModel;
use App\Modules\Loyalty\Infrastructure\Models\LoyaltyTransactionModel;
use App\Modules\Sales\Domain\Events\SalesOrderConfirmed;
use App\Modules\Sales\Infrastructure\Models\SalesOrderModel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LoyaltyEventSubscriber
{
    public function handleSalesOrderConfirmed(SalesOrderConfirmed $event)
    {
        $soId = $event->orderId;
        $order = SalesOrderModel::find($soId);

        if (!$order) {
            return;
        }

        // Convert order total to points. For example: 10 Bs = 1 point
        $pointsEarned = floor($order->total_amount / 10);
        
        if ($pointsEarned <= 0) {
            return;
        }

        // Find loyalty account for this customer
        $account = LoyaltyAccountModel::where('customer_id', $order->customer_id)->first();
        if (!$account) {
            return;
        }

        // Add points
        $account->points_balance += $pointsEarned;
        $account->lifetime_points += $pointsEarned;
        $account->save();

        // Create transaction record
        LoyaltyTransactionModel::create([
            'id' => Str::uuid()->toString(),
            'account_id' => $account->id,
            'type' => 'Earned',
            'points' => $pointsEarned,
            'description' => "Puntos por Orden de Venta " . $order->number
        ]);

        Log::info("LOYALTY: Awarded {$pointsEarned} points to customer {$order->customer_id}");
    }

    public function subscribe($events): void
    {
        $events->listen(
            SalesOrderConfirmed::class,
            [LoyaltyEventSubscriber::class, 'handleSalesOrderConfirmed']
        );
    }
}
