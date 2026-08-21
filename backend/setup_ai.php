<?php

$basePath = __DIR__ . '/app/Modules/AiAssistant';

$dirs = [
    "$basePath/Domain/Contracts",
    "$basePath/Domain/Entities",
    "$basePath/Application/UseCases",
    "$basePath/Infrastructure/Providers",
    "$basePath/Infrastructure/Models",
    "$basePath/Presentation/Controllers"
];

foreach ($dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}

// ---------------------------------------------------------
// DOMAIN (Contracts)
// ---------------------------------------------------------
$providerInterface = "<?php\nnamespace App\Modules\AiAssistant\Domain\Contracts;\n\ninterface AiProviderInterface\n{\n    /**\n     * Send a message to the AI and get a response.\n     * @return array ['content' => string, 'tokens' => ['prompt' => int, 'completion' => int, 'total' => int]]\n     */\n    public function sendMessage(array \$messages, array \$tools = []): array;\n}\n";
file_put_contents("$basePath/Domain/Contracts/AiProviderInterface.php", $providerInterface);

// ---------------------------------------------------------
// APPLICATION (Use Cases)
// ---------------------------------------------------------
$processMessage = "<?php\nnamespace App\Modules\AiAssistant\Application\UseCases;\n\nuse App\Modules\AiAssistant\Domain\Contracts\AiProviderInterface;\nuse App\Modules\AiAssistant\Infrastructure\Models\AiChatSessionModel;\nuse App\Modules\AiAssistant\Infrastructure\Models\AiChatMessageModel;\nuse App\Modules\AiAssistant\Infrastructure\Models\AiTokenAuditModel;\nuse Illuminate\Support\Str;\n\nclass ProcessUserMessageUseCase\n{\n    public function __construct(private AiProviderInterface \$aiProvider) {}\n\n    public function execute(string \$sessionId, string \$companyId, string \$userId, string \$message): array\n    {\n        \$session = AiChatSessionModel::firstOrCreate(\n            ['id' => \$sessionId],\n            ['company_id' => \$companyId, 'user_id' => \$userId, 'title' => 'Conversación ' . date('Y-m-d')]\n        );\n\n        // Save user message\n        AiChatMessageModel::create([\n            'id' => (string) Str::uuid(),\n            'session_id' => \$session->id,\n            'role' => 'user',\n            'content' => \$message\n        ]);\n\n        // Build history\n        \$history = AiChatMessageModel::where('session_id', \$session->id)\n            ->orderBy('created_at')\n            ->get()\n            ->map(fn(\$msg) => ['role' => \$msg->role, 'content' => \$msg->content])\n            ->toArray();\n\n        // System Prompt\n        array_unshift(\$history, [\n            'role' => 'system',\n            'content' => 'Eres Kamelie Copilot, el asistente inteligente del ERP. Eres experto en operaciones de negocio. Responde de forma clara y concisa.'\n        ]);\n\n        \$startTime = microtime(true);\n        \n        // Call Provider\n        \$response = \$this->aiProvider->sendMessage(\$history);\n        \n        \$endTime = microtime(true);\n        \$responseTimeMs = (int) ((\$endTime - \$startTime) * 1000);\n\n        // Save assistant message\n        \$assistantMsg = AiChatMessageModel::create([\n            'id' => (string) Str::uuid(),\n            'session_id' => \$session->id,\n            'role' => 'assistant',\n            'content' => \$response['content'],\n            'skill_used' => \$response['skill_used'] ?? null\n        ]);\n\n        // Audit Tokens\n        if (isset(\$response['tokens'])) {\n            AiTokenAuditModel::create([\n                'id' => (string) Str::uuid(),\n                'company_id' => \$companyId,\n                'user_id' => \$userId,\n                'session_id' => \$session->id,\n                'provider' => 'OpenAI', // Should be dynamic in full version\n                'model' => 'gpt-4o-mini', // Should be dynamic\n                'prompt_tokens' => \$response['tokens']['prompt'],\n                'completion_tokens' => \$response['tokens']['completion'],\n                'total_tokens' => \$response['tokens']['total'],\n                'estimated_cost' => 0.0001, // Mock logic\n                'response_time_ms' => \$responseTimeMs\n            ]);\n        }\n\n        return [\n            'message' => \$assistantMsg->content,\n            'tokens' => \$response['tokens'] ?? null\n        ];\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/ProcessUserMessageUseCase.php", $processMessage);

$getHistory = "<?php\nnamespace App\Modules\AiAssistant\Application\UseCases;\n\nuse App\Modules\AiAssistant\Infrastructure\Models\AiChatMessageModel;\n\nclass GetChatHistoryUseCase\n{\n    public function execute(string \$sessionId): array\n    {\n        return AiChatMessageModel::where('session_id', \$sessionId)\n            ->orderBy('created_at', 'asc')\n            ->get()\n            ->toArray();\n    }\n}\n";
file_put_contents("$basePath/Application/UseCases/GetChatHistoryUseCase.php", $getHistory);


// ---------------------------------------------------------
// INFRASTRUCTURE (Models & Providers)
// ---------------------------------------------------------
$sessionModel = "<?php\nnamespace App\Modules\AiAssistant\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass AiChatSessionModel extends Model {\n    protected \$table = 'ai_chat_sessions';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'user_id', 'title', 'status'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/AiChatSessionModel.php", $sessionModel);

$messageModel = "<?php\nnamespace App\Modules\AiAssistant\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass AiChatMessageModel extends Model {\n    protected \$table = 'ai_chat_messages';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'session_id', 'role', 'content', 'skill_used'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/AiChatMessageModel.php", $messageModel);

$auditModel = "<?php\nnamespace App\Modules\AiAssistant\Infrastructure\Models;\nuse Illuminate\Database\Eloquent\Model;\nclass AiTokenAuditModel extends Model {\n    protected \$table = 'ai_token_audits';\n    public \$incrementing = false;\n    protected \$keyType = 'string';\n    protected \$fillable = ['id', 'company_id', 'user_id', 'session_id', 'provider', 'model', 'prompt_tokens', 'completion_tokens', 'total_tokens', 'estimated_cost', 'response_time_ms'];\n}\n";
file_put_contents("$basePath/Infrastructure/Models/AiTokenAuditModel.php", $auditModel);

$openAiProvider = "<?php\nnamespace App\Modules\AiAssistant\Infrastructure\Providers;\n\nuse App\Modules\AiAssistant\Domain\Contracts\AiProviderInterface;\nuse Illuminate\Support\Facades\Http;\nuse Illuminate\Support\Facades\Log;\n\nclass OpenAiProvider implements AiProviderInterface\n{\n    public function sendMessage(array \$messages, array \$tools = []): array\n    {\n        // For MVP, we simulate a response if API key is not set to avoid breaking the local dev environment\n        \$apiKey = env('OPENAI_API_KEY');\n        \n        if (!\$apiKey) {\n            Log::warning('OPENAI_API_KEY not set. Using Mock AI Response.');\n            // Simulated network delay\n            usleep(800000);\n            return [\n                'content' => 'Hola, soy Kamelie Copilot. Esta es una respuesta simulada (Mock) porque no hay una API Key configurada. ¡Estoy listo para ayudarte con tus datos de ERP!',\n                'tokens' => ['prompt' => 120, 'completion' => 45, 'total' => 165]\n            ];\n        }\n\n        \$response = Http::withToken(\$apiKey)->post('https://api.openai.com/v1/chat/completions', [\n            'model' => 'gpt-4o-mini',\n            'messages' => \$messages,\n        ]);\n\n        if (\$response->failed()) {\n            Log::error('OpenAI API Error: ' . \$response->body());\n            return ['content' => 'Ocurrió un error al consultar a OpenAI.', 'tokens' => null];\n        }\n\n        \$data = \$response->json();\n        return [\n            'content' => \$data['choices'][0]['message']['content'] ?? '',\n            'tokens' => [\n                'prompt' => \$data['usage']['prompt_tokens'] ?? 0,\n                'completion' => \$data['usage']['completion_tokens'] ?? 0,\n                'total' => \$data['usage']['total_tokens'] ?? 0,\n            ]\n        ];\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/Providers/OpenAiProvider.php", $openAiProvider);

$providerCode = "<?php\nnamespace App\Modules\AiAssistant\Infrastructure;\n\nuse Illuminate\Support\ServiceProvider;\nuse App\Modules\AiAssistant\Domain\Contracts\AiProviderInterface;\nuse App\Modules\AiAssistant\Infrastructure\Providers\OpenAiProvider;\n\nclass AiAssistantServiceProvider extends ServiceProvider\n{\n    public function register(): void\n    {\n        // We bind the Interface to the specific strategy. We can change this to GeminiProvider later.\n        \$this->app->bind(AiProviderInterface::class, OpenAiProvider::class);\n    }\n}\n";
file_put_contents("$basePath/Infrastructure/AiAssistantServiceProvider.php", $providerCode);

// ---------------------------------------------------------
// PRESENTATION (Controllers)
// ---------------------------------------------------------
$aiController = "<?php\nnamespace App\Modules\AiAssistant\Presentation\Controllers;\n\nuse App\Http\Controllers\Controller;\nuse App\Modules\AiAssistant\Application\UseCases\ProcessUserMessageUseCase;\nuse App\Modules\AiAssistant\Application\UseCases\GetChatHistoryUseCase;\nuse Illuminate\Http\Request;\nuse Illuminate\Support\Str;\n\nclass AiChatController extends Controller\n{\n    public function __construct(\n        private ProcessUserMessageUseCase \$processMsg,\n        private GetChatHistoryUseCase \$getHistory\n    ) {}\n\n    public function sendMessage(Request \$request)\n    {\n        \$companyId = '00000000-0000-0000-0000-000000000001';\n        \$userId = '00000000-0000-0000-0000-000000000000'; // Admin mock\n        \n        \$sessionId = \$request->input('session_id') ?? (string) Str::uuid();\n        \$message = \$request->input('message');\n\n        \$result = \$this->processMsg->execute(\$sessionId, \$companyId, \$userId, \$message);\n\n        return response()->json([\n            'session_id' => \$sessionId,\n            'reply' => \$result['message']\n        ]);\n    }\n\n    public function getHistory(string \$sessionId)\n    {\n        \$history = \$this->getHistory->execute(\$sessionId);\n        return response()->json(['data' => \$history]);\n    }\n}\n";
file_put_contents("$basePath/Presentation/Controllers/AiChatController.php", $aiController);

echo "Scaffolding de AI Assistant completo.\n";
