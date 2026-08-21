<?php
namespace App\Modules\AiAssistant\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AiAssistant\Application\UseCases\ProcessUserMessageUseCase;
use App\Modules\AiAssistant\Application\UseCases\GetChatHistoryUseCase;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AiChatController extends Controller
{
    public function __construct(
        private ProcessUserMessageUseCase $processMsg,
        private GetChatHistoryUseCase $getHistory
    ) {}

    public function sendMessage(Request $request)
    {
        $companyId = '00000000-0000-0000-0000-000000000001';
        $userId = '00000000-0000-0000-0000-000000000000'; // Admin mock
        
        $sessionId = $request->input('session_id') ?? (string) Str::uuid();
        $message = $request->input('message');

        $result = $this->processMsg->execute($sessionId, $companyId, $userId, $message);

        return response()->json([
            'session_id' => $sessionId,
            'reply' => $result['message']
        ]);
    }

    public function getHistory(string $sessionId)
    {
        $history = $this->getHistory->execute($sessionId);
        return response()->json(['data' => $history]);
    }
}
