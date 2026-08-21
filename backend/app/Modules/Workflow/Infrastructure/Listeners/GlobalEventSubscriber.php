<?php
namespace App\Modules\Workflow\Infrastructure\Listeners;

use App\Modules\Workflow\Application\UseCases\ProcessDomainEventUseCase;
use Illuminate\Support\Facades\Log;

class GlobalEventSubscriber
{
    public function __construct(private ProcessDomainEventUseCase $useCase) {}

    // This will listen to any event starting with 'DomainEvent:'
    public function handle($eventName, $payload)
    {
        // We expect payload to be an array containing the serialized event data
        // The event name is usually the class name, let's extract the short name
        $shortName = class_basename($eventName);
        
        // Ex: App\Modules\Sales\Domain\Events\SalesOrderConfirmed -> SalesOrderConfirmed
        Log::info("WORKFLOW: Intercepted Event {$shortName}");
        
        // We run the use case which is synchronous but it dispatches async jobs
        $eventData = method_exists($payload[0], 'toArray') ? $payload[0]->toArray() : (array) $payload[0];
        $this->useCase->execute($shortName, $eventData);
    }

    public function subscribe($events): void
    {
        // Using wildcard to listen to all generic DomainEvents (this requires firing them via Laravel's event dispatcher)
        $events->listen('App\Modules\*\Domain\Events\*', [GlobalEventSubscriber::class, 'handle']);
    }
}
