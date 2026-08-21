<?php
namespace App\Modules\AiAssistant\Infrastructure;

use Illuminate\Support\ServiceProvider;
use App\Modules\AiAssistant\Domain\Contracts\AiProviderInterface;
use App\Modules\AiAssistant\Infrastructure\Providers\OpenAiProvider;

class AiAssistantServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // We bind the Interface to the specific strategy. We can change this to GeminiProvider later.
        $this->app->bind(AiProviderInterface::class, OpenAiProvider::class);
    }
}
