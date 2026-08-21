<?php
namespace App\Modules\AiAssistant\Application\UseCases;

use App\Modules\AiAssistant\Domain\Contracts\AiProviderInterface;
use App\Modules\AiAssistant\Infrastructure\Models\AiChatSessionModel;
use App\Modules\AiAssistant\Infrastructure\Models\AiChatMessageModel;
use App\Modules\AiAssistant\Infrastructure\Models\AiTokenAuditModel;
use Illuminate\Support\Str;

class ProcessUserMessageUseCase
{
    public function __construct(private AiProviderInterface $aiProvider) {}

    public function execute(string $sessionId, string $companyId, string $userId, string $message): array
    {
        $session = AiChatSessionModel::firstOrCreate(
            ['id' => $sessionId],
            ['company_id' => $companyId, 'user_id' => $userId, 'title' => 'Conversación ' . date('Y-m-d')]
        );

        // Save user message
        AiChatMessageModel::create([
            'id' => (string) Str::uuid(),
            'session_id' => $session->id,
            'role' => 'user',
            'content' => $message
        ]);

        // Build history
        $history = AiChatMessageModel::where('session_id', $session->id)
            ->orderBy('created_at')
            ->get()
            ->map(fn($msg) => ['role' => $msg->role, 'content' => $msg->content])
            ->toArray();

        // System Prompt
        array_unshift($history, [
            'role' => 'system',
            'content' => 'Eres Kamelie Copilot, el asistente inteligente del ERP. Eres experto en operaciones de negocio. Responde de forma clara y concisa.'
        ]);

        $startTime = microtime(true);
        
        // Call Provider
        $response = $this->aiProvider->sendMessage($history);
        
        $endTime = microtime(true);
        $responseTimeMs = (int) (($endTime - $startTime) * 1000);

        // Save assistant message
        $assistantMsg = AiChatMessageModel::create([
            'id' => (string) Str::uuid(),
            'session_id' => $session->id,
            'role' => 'assistant',
            'content' => $response['content'],
            'skill_used' => $response['skill_used'] ?? null
        ]);

        // Audit Tokens
        if (isset($response['tokens'])) {
            AiTokenAuditModel::create([
                'id' => (string) Str::uuid(),
                'company_id' => $companyId,
                'user_id' => $userId,
                'session_id' => $session->id,
                'provider' => 'OpenAI', // Should be dynamic in full version
                'model' => 'gpt-4o-mini', // Should be dynamic
                'prompt_tokens' => $response['tokens']['prompt'],
                'completion_tokens' => $response['tokens']['completion'],
                'total_tokens' => $response['tokens']['total'],
                'estimated_cost' => 0.0001, // Mock logic
                'response_time_ms' => $responseTimeMs
            ]);
        }

        return [
            'message' => $assistantMsg->content,
            'tokens' => $response['tokens'] ?? null
        ];
    }
}
