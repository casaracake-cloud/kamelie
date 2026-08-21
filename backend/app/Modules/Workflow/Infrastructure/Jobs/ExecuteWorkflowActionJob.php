<?php
namespace App\Modules\Workflow\Infrastructure\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use App\Modules\Workflow\Infrastructure\Models\WorkflowExecutionModel;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;

class ExecuteWorkflowActionJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private string $workflowId,
        private array $action,
        private string $eventName,
        private array $payload
    ) {}

    public function handle(): void
    {
        $startTime = microtime(true);
        $status = 'Success';
        $errorMessage = null;

        try {
            // Mock action execution (MVP)
            $actionType = $this->action['action_type'];
            if ($actionType === 'InternalNotification') {
                Log::info("WF-ACTION: Internal Notification for WF {$this->workflowId}");
            } elseif ($actionType === 'CreateTask') {
                Log::info("WF-ACTION: Creating CRM Task for WF {$this->workflowId}");
            }
            // Simulate work
            usleep(100000);
        } catch (\Exception $e) {
            $status = 'Failed';
            $errorMessage = $e->getMessage();
            Log::error("WF-ACTION FAILED: " . $e->getMessage());
        }

        $endTime = microtime(true);

        // Log Execution
        WorkflowExecutionModel::create([
            'id' => (string) Str::uuid(),
            'workflow_id' => $this->workflowId,
            'event_name' => $this->eventName,
            'executed_at' => now(),
            'status' => $status,
            'execution_time_ms' => (int) (($endTime - $startTime) * 1000),
            'error_message' => $errorMessage
        ]);
    }
}
