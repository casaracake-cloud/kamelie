<?php
require 'backend/vendor/autoload.php';
$app = require_once 'backend/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$session = DB::table('cash_sessions')->first();
$product = DB::table('products')->where('product_type', 'FinishedGood')->first();

$req = new \Illuminate\Http\Request();
$req->merge([
    'session_id' => $session->id,
    'sales_channel' => 'Store',
    'payment_method' => 'Cash',
    'lines' => [
        [
            'product_id' => $product->id,
            'quantity' => 1
        ]
    ]
]);
try {
    $res = app(\App\Modules\POS\Presentation\Controllers\PosController::class)->createTicket($req);
    echo $res->getContent();
} catch (\Exception $e) {
    echo "EXCEPTION: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
} catch (\Throwable $e) {
    echo "THROWABLE: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}
