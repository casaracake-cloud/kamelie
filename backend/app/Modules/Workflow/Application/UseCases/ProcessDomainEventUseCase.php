<?php
namespace App\Modules\Workflow\Application\UseCases;

use App\Modules\Workflow\Domain\Services\RuleEvaluatorService;
use App\Modules\Workflow\Infrastructure\Models\WorkflowModel;
use App\Modules\Workflow\Infrastructure\Jobs\ExecuteWorkflowActionJob;

class ProcessDomainEventUseCase
{
    public function __construct(private RuleEvaluatorService $evaluator) {}

    public function execute(string $eventName, array $payload): void
    {
        // 1. Find all active workflows listening to this event
        $workflows = WorkflowModel::where('status', 'Active')
            ->where('trigger_event', $eventName)
            ->with(['conditions', 'actions'])
            ->get();

        foreach ($workflows as $workflow) {
            // 2. Evaluate conditions
            $conditionsPassed = true;
            if ($workflow->conditions->isNotEmpty()) {
                $conditionsPassed = $this->evaluator->evaluate($workflow->conditions->toArray(), $payload);
            }

            // 3. If passed, dispatch jobs for each action
            if ($conditionsPassed) {
                foreach ($workflow->actions as $action) {
                    dispatch(new ExecuteWorkflowActionJob($workflow->id, $action->toArray(), $eventName, $payload));
                }
            }
        }
    }
}
