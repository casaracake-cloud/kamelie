<?php
namespace App\Modules\AiAssistant\Application\UseCases;

use App\Modules\AiAssistant\Infrastructure\Models\AiChatMessageModel;

class GetChatHistoryUseCase
{
    public function execute(string $sessionId): array
    {
        return AiChatMessageModel::where('session_id', $sessionId)
            ->orderBy('created_at', 'asc')
            ->get()
            ->toArray();
    }
}
