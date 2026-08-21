<?php

$basePath = __DIR__ . '/app/Modules/Finance';

$dirs = [
    "$basePath/Domain/Contracts",
    "$basePath/Domain/Entities",
    "$basePath/Application/UseCases",
    "$basePath/Infrastructure/Providers",
    "$basePath/Infrastructure/Models",
    "$basePath/Infrastructure/Repositories",
    "$basePath/Presentation/Controllers"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ---------------------------------------------------------
// DOMAIN (Contracts)
// ---------------------------------------------------------
$receivableInterface = "<?php\nnamespace App\Modules\Finance\Domain\Contracts;\n\ninterface ReceivableRepositoryInterface\n{\n    public function save(array \$data): void;\n    public function findById(string \$id): ?array;\n}\n";
file_put_contents("$basePath/Domain/Contracts/ReceivableRepositoryInterface.php", $receivableInterface);

$payableInterface = "<?php\nnamespace App\Modules\Finance\Domain\Contracts;\n\ninterface PayableRepositoryInterface\n{\n    public function save(array \$data): void;\n    public function findById(string \$id): ?array;\n}\n";
file_put_contents("$basePath/Domain/Contracts/PayableRepositoryInterface.php", $payableInterface);

// ---------------------------------------------------------
// APPLICATION (Use Cases)
// ---------------------------------------------------------
$applyPaymentUse = "<?php\nnamespace App\Modules\Finance\Application\UseCases;\n\nuse App\Modules\Finance\Infrastructure\Models\AccountReceivableModel;\nuse App\Modules\Finance\Infrastructure\Models\PaymentApplicationModel;\nuse Illuminate\Support\Str;\n\nclass ApplyPaymentToReceivableUseCase\n{\n    public function execute(string \$receivableId, float \$amount, string \$cashTransactionId, string \$companyId): void\n    {\n        \$receivable = AccountReceivableModel::findOrFail(\$receivableId);\n        \n        // Validation\n        if (\$amount <= 0 || \$amount > \$receivable->amount_due) {\n            throw new \Exception('Invalid payment amount');\n        }\n\n        // Update Balances\n        \$receivable->amount_paid += \$amount;\n        \$receivable->amount_due -= \$amount;\n        \n        if (\$receivable->amount_due == 0) {\n            \$receivable->status = 'Paid';\n        } else {\n            \$receivable->status = 'PartiallyPaid';\n        }\n        \$receivable->save();\n\n        // Register Application\n        PaymentApplicationModel::create([\n            'id' => (string) Str::uuid(),\n            'company_id' => \$companyId,\n            'obligation_id' => \$receivableId,\n            'obligation_type' => 'receivable',\n            'cash_transaction_id' => \$cashTransactionId,\n            'amount_applied' => \$amount\n        ]);\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/ApplyPaymentToReceivableUseCase.php", $applyPaymentUse);

$createReceivableUse = "<?php\nnamespace App\Modules\Finance\Application\UseCases;\n\nuse App\Modules\Finance\Infrastructure\Models\AccountReceivableModel;\nuse Illuminate\Support\Str;\nuse Carbon\Carbon;\n\nclass CreateAccountReceivableUseCase\n{\n    public function execute(array \$data): void\n    {\n        AccountReceivableModel::create([\n            'id' => (string) Str::uuid(),\n            'company_id' => \$data['company_id'],\n            'customer_id' => \$data['customer_id'],\n            'source_document_id' => \$data['source_document_id'] ?? null,\n            'source_document_type' => \$data['source_document_type'] ?? null,\n            'amount_total' => \$data['amount_total'],\n            'amount_due' => \$data['amount_total'],\n            'amount_paid' => 0,\n            'due_date' => Carbon::now()->addDays(\$data['days_to_due'] ?? 0),\n            'status' => 'Open'\n        ]);\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/CreateAccountReceivableUseCase.php", $createReceivableUse);


// ---------------------------------------------------------
// INFRASTRUCTURE (Models)
// ---------------------------------------------------------
$ptModel = "<?php\nnamespace App\Modules\Finance\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass PaymentTermModel extends Model {\n    protected \$table = 'payment_terms';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'name', 'is_credit', 'days_to_due'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/PaymentTermModel.php", $ptModel);

$arModel = "<?php\nnamespace App\Modules\Finance\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass AccountReceivableModel extends Model {\n    protected \$table = 'account_receivables';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'customer_id', 'source_document_id', 'source_document_type', 'amount_total', 'amount_paid', 'amount_due', 'due_date', 'status'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/AccountReceivableModel.php", $arModel);

$apModel = "<?php\nnamespace App\Modules\Finance\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass AccountPayableModel extends Model {\n    protected \$table = 'account_payables';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'supplier_id', 'source_document_id', 'source_document_type', 'amount_total', 'amount_paid', 'amount_due', 'due_date', 'status'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/AccountPayableModel.php", $apModel);

$paModel = "<?php\nnamespace App\Modules\Finance\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass PaymentApplicationModel extends Model {\n    protected \$table = 'payment_applications';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'obligation_id', 'obligation_type', 'cash_transaction_id', 'amount_applied', 'applied_at'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/PaymentApplicationModel.php", $paModel);

// ---------------------------------------------------------
// INFRASTRUCTURE (Provider)
// ---------------------------------------------------------
$providerCode = "<?php\nnamespace App\Modules\Finance\Infrastructure;\n\nuse Illuminate\Support\ServiceProvider;\n\nclass FinanceServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n        // Bindings would go here\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/FinanceServiceProvider.php", $providerCode);

// ---------------------------------------------------------
// PRESENTATION (Controllers)
// ---------------------------------------------------------
$arController = "<?php\nnamespace App\Modules\Finance\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\Finance\Infrastructure\Models\AccountReceivableModel;\nuse App\Modules\Finance\Application\UseCases\ApplyPaymentToReceivableUseCase;\nuse Illuminate\Http\Request;\nuse Illuminate\Support\Facades\DB;\n\nclass ReceivablesController extends Controller\n{\n    public function __construct(private ApplyPaymentToReceivableUseCase \$applyPayment) {}\n\n    public function index()\n    {\n        // We join with customers just to get the name for the frontend\n        \$data = DB::table('account_receivables')\n            ->join('customers', 'account_receivables.customer_id', '=', 'customers.id')\n            ->select('account_receivables.*', 'customers.name as customer_name')\n            ->orderBy('due_date', 'asc')\n            ->get();\n            \n        return response()->json(['data' => \$data]);\n    }\n\n    public function applyPayment(Request \$request, \$id)\n    {\n        \$amount = (float) \$request->input('amount');\n        \$cashTransactionId = \$request->input('cash_transaction_id') ?? '00000000-0000-0000-0000-000000000000';\n        \$companyId = '00000000-0000-0000-0000-000000000001';\n\n        \$this->applyPayment->execute(\$id, \$amount, \$cashTransactionId, \$companyId);\n        return response()->json(['message' => 'Payment applied successfully']);\n    }\n}\n";
file_put_contents("$basePath/Presentation/Controllers/ReceivablesController.php", $arController);

echo "Scaffolding de Finance completo.\n";
