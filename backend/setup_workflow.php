<?php

$basePath = __DIR__ . '/app/Modules/Workflow';

$dirs = [
    "$basePath/Domain/Entities",
    "$basePath/Domain/ValueObjects",
    "$basePath/Domain/Events",
    "$basePath/Domain/Services",
    "$basePath/Application/UseCases",
    "$basePath/Infrastructure/Models",
    "$basePath/Infrastructure/Listeners",
    "$basePath/Infrastructure/Jobs",
    "$basePath/Presentation/Controllers"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ---------------------------------------------------------
// DOMAIN (Services)
// ---------------------------------------------------------
$evaluator = "<?php\nnamespace App\Modules\Workflow\Domain\Services;\n\nclass RuleEvaluatorService\n{\n    public function evaluate(array \$conditions, array \$payload): bool\n    {\n        foreach (\$conditions as \$condition) {\n            if (!\$this->evaluateCondition(\$condition, \$payload)) {\n                return false;\n            }\n        }\n        return true;\n    }\n\n    private function evaluateCondition(array \$condition, array \$payload): bool\n    {\n        \$field = \$condition['field'] ?? '';\n        \$operator = \$condition['operator'] ?? '=';\n        \$expectedValue = \$condition['value'] ?? '';\n        \n        // Default false if field doesn't exist in payload\n        \$actualValue = data_get(\$payload, \$field);\n        if (\$actualValue === null) return false;\n\n        return match (\$operator) {\n            '=' => \$actualValue == \$expectedValue,\n            '!=' => \$actualValue != \$expectedValue,\n            '>' => (float)\$actualValue > (float)\$expectedValue,\n            '<' => (float)\$actualValue < (float)\$expectedValue,\n            'contains' => str_contains((string)\$actualValue, (string)\$expectedValue),\n            default => false,\n        };\n    }\n}\n";
file_put_contents("$basePath/Domain/Services/RuleEvaluatorService.php", $evaluator);

// ---------------------------------------------------------
// APPLICATION (Use Cases)
// ---------------------------------------------------------
$processEvent = "<?php\nnamespace App\Modules\Workflow\Application\UseCases;\n\nuse App\Modules\Workflow\Domain\Services\RuleEvaluatorService;\nuse App\Modules\Workflow\Infrastructure\Models\WorkflowModel;\nuse App\Modules\Workflow\Infrastructure\Jobs\ExecuteWorkflowActionJob;\n\nclass ProcessDomainEventUseCase\n{\n    public function __construct(private RuleEvaluatorService \$evaluator) {}\n\n    public function execute(string \$eventName, array \$payload): void\n    {\n        // 1. Find all active workflows listening to this event\n        \$workflows = WorkflowModel::where('status', 'Active')\n            ->where('trigger_event', \$eventName)\n            ->with(['conditions', 'actions'])\n            ->get();\n\n        foreach (\$workflows as \$workflow) {\n            // 2. Evaluate conditions\n            \$conditionsPassed = true;\n            if (\$workflow->conditions->isNotEmpty()) {\n                \$conditionsPassed = \$this->evaluator->evaluate(\$workflow->conditions->toArray(), \$payload);\n            }\n\n            // 3. If passed, dispatch jobs for each action\n            if (\$conditionsPassed) {\n                foreach (\$workflow->actions as \$action) {\n                    dispatch(new ExecuteWorkflowActionJob(\$workflow->id, \$action->toArray(), \$eventName, \$payload));\n                }\n            }\n        }\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/ProcessDomainEventUseCase.php", $processEvent);

// ---------------------------------------------------------
// INFRASTRUCTURE (Models & Jobs)
// ---------------------------------------------------------
$wfModel = "<?php\nnamespace App\Modules\Workflow\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass WorkflowModel extends Model {\n    protected \$table = 'workflows';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'name', 'description', 'trigger_event', 'status'];\n    public function conditions() { return \$this->hasMany(WorkflowConditionModel::class, 'workflow_id', 'id'); }\n    public function actions() { return \$this->hasMany(WorkflowActionModel::class, 'workflow_id', 'id'); }\n}\n";
file_put_contents("$basePath/Infrastructure/Models/WorkflowModel.php", $wfModel);

$wfCond = "<?php\nnamespace App\Modules\Workflow\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass WorkflowConditionModel extends Model {\n    protected \$table = 'workflow_conditions';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'workflow_id', 'field', 'operator', 'value'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/WorkflowConditionModel.php", $wfCond);

$wfAction = "<?php\nnamespace App\Modules\Workflow\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass WorkflowActionModel extends Model {\n    protected \$table = 'workflow_actions';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'workflow_id', 'action_type', 'configuration'];\n    protected \$casts = ['configuration' => 'array'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/WorkflowActionModel.php", $wfAction);

$wfExecution = "<?php\nnamespace App\Modules\Workflow\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass WorkflowExecutionModel extends Model {\n    protected \$table = 'workflow_executions';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'workflow_id', 'event_name', 'executed_at', 'status', 'execution_time_ms', 'error_message'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/WorkflowExecutionModel.php", $wfExecution);

$job = "<?php\nnamespace App\Modules\Workflow\Infrastructure\Jobs;\n\nuse Illuminate\Bus\Queueable;\nuse Illuminate\Contracts\Queue\ShouldQueue;\nuse Illuminate\Foundation\Bus\Dispatchable;\nuse Illuminate\Queue\InteractsWithQueue;\nuse Illuminate\Queue\SerializesModels;\nuse App\Modules\Workflow\Infrastructure\Models\WorkflowExecutionModel;\nuse Illuminate\Support\Str;\nuse Illuminate\Support\Facades\Log;\n\nclass ExecuteWorkflowActionJob implements ShouldQueue\n{\n    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;\n\n    public function __construct(\n        private string \$workflowId,\n        private array \$action,\n        private string \$eventName,\n        private array \$payload\n    ) {}\n\n    public function handle(): void\n    {\n        \$startTime = microtime(true);\n        \$status = 'Success';\n        \$errorMessage = null;\n\n        try {\n            // Mock action execution (MVP)\n            \$actionType = \$this->action['action_type'];\n            if (\$actionType === 'InternalNotification') {\n                Log::info(\"WF-ACTION: Internal Notification for WF {\$this->workflowId}\");\n            } elseif (\$actionType === 'CreateTask') {\n                Log::info(\"WF-ACTION: Creating CRM Task for WF {\$this->workflowId}\");\n            }\n            // Simulate work\n            usleep(100000);\n        } catch (\\Exception \$e) {\n            \$status = 'Failed';\n            \$errorMessage = \$e->getMessage();\n            Log::error(\"WF-ACTION FAILED: \" . \$e->getMessage());\n        }\n\n        \$endTime = microtime(true);\n\n        // Log Execution\n        WorkflowExecutionModel::create([\n            'id' => (string) Str::uuid(),\n            'workflow_id' => \$this->workflowId,\n            'event_name' => \$this->eventName,\n            'executed_at' => now(),\n            'status' => \$status,\n            'execution_time_ms' => (int) ((\$endTime - \$startTime) * 1000),\n            'error_message' => \$errorMessage\n        ]);\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/Jobs/ExecuteWorkflowActionJob.php", $job);

$listener = "<?php\nnamespace App\Modules\Workflow\Infrastructure\Listeners;\n\nuse App\Modules\Workflow\Application\UseCases\ProcessDomainEventUseCase;\nuse Illuminate\Support\Facades\Log;\n\nclass GlobalEventSubscriber\n{\n    public function __construct(private ProcessDomainEventUseCase \$useCase) {}\n\n    // This will listen to any event starting with 'DomainEvent:'\n    public function handle(\$eventName, \$payload)\n    {\n        // We expect payload to be an array containing the serialized event data\n        // The event name is usually the class name, let's extract the short name\n        \$shortName = class_basename(\$eventName);\n        \n        // Ex: App\\Modules\\Sales\\Domain\\Events\\SalesOrderConfirmed -> SalesOrderConfirmed\n        Log::info(\"WORKFLOW: Intercepted Event {\$shortName}\");\n        \n        // We run the use case which is synchronous but it dispatches async jobs\n        \$this->useCase->execute(\$shortName, \$payload[0]->toArray() ?? []);\n    }\n\n    public function subscribe(\$events): void\n    {\n        // Using wildcard to listen to all generic DomainEvents (this requires firing them via Laravel's event dispatcher)\n        \$events->listen('App\Modules\*\Domain\Events\*', [GlobalEventSubscriber::class, 'handle']);\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/Listeners/GlobalEventSubscriber.php", $listener);

$providerCode = "<?php\nnamespace App\Modules\Workflow\Infrastructure;\n\nuse Illuminate\Support\ServiceProvider;\nuse Illuminate\Support\Facades\Event;\nuse App\Modules\Workflow\Infrastructure\Listeners\GlobalEventSubscriber;\n\nclass WorkflowServiceProvider extends ServiceProvider\n{\n    public function boot(): void\n    {\n        // Register the global subscriber\n        Event::subscribe(GlobalEventSubscriber::class);\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/WorkflowServiceProvider.php", $providerCode);

// ---------------------------------------------------------
// PRESENTATION (Controllers)
// ---------------------------------------------------------
$wfController = "<?php\nnamespace App\Modules\Workflow\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\Workflow\Infrastructure\Models\WorkflowModel;\nuse Illuminate\Http\Request;\n\nclass WorkflowController extends Controller\n{\n    public function index(Request \$request)\n    {\n        \$companyId = '00000000-0000-0000-0000-000000000001';\n        \$workflows = WorkflowModel::where('company_id', \$companyId)->get();\n        return response()->json(['data' => \$workflows]);\n    }\n}\n";
file_put_contents("$basePath/Presentation/Controllers/WorkflowController.php", $wfController);

echo "Scaffolding de Workflow completo.\n";
