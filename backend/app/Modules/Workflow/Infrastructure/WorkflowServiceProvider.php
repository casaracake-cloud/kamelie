<?php
namespace App\Modules\Workflow\Infrastructure;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Event;
use App\Modules\Workflow\Infrastructure\Listeners\GlobalEventSubscriber;

class WorkflowServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Register the global subscriber
        Event::subscribe(GlobalEventSubscriber::class);
    }
}
