<?php
namespace App\Modules\AiAssistant\Infrastructure\Providers;

use App\Modules\AiAssistant\Domain\Contracts\AiProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiProvider implements AiProviderInterface
{
    public function sendMessage(array $messages, array $tools = []): array
    {
        // For MVP, we simulate a response if API key is not set to avoid breaking the local dev environment
        $apiKey = env('OPENAI_API_KEY');
        
        if (!$apiKey) {
            Log::warning('OPENAI_API_KEY not set. Using Mock AI Response.');
            // Simulated network delay
            usleep(800000);
            return [
                'content' => 'Hola, soy Kamelie Copilot. Esta es una respuesta simulada (Mock) porque no hay una API Key configurada. ¡Estoy listo para ayudarte con tus datos de ERP!',
                'tokens' => ['prompt' => 120, 'completion' => 45, 'total' => 165]
            ];
        }

        $response = Http::withToken($apiKey)->post('https://api.openai.com/v1/chat/completions', [
            'model' => 'gpt-4o-mini',
            'messages' => $messages,
        ]);

        if ($response->failed()) {
            Log::error('OpenAI API Error: ' . $response->body());
            return ['content' => 'Ocurrió un error al consultar a OpenAI.', 'tokens' => null];
        }

        $data = $response->json();
        return [
            'content' => $data['choices'][0]['message']['content'] ?? '',
            'tokens' => [
                'prompt' => $data['usage']['prompt_tokens'] ?? 0,
                'completion' => $data['usage']['completion_tokens'] ?? 0,
                'total' => $data['usage']['total_tokens'] ?? 0,
            ]
        ];
    }
}
