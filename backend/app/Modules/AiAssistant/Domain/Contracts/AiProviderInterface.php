<?php
namespace App\Modules\AiAssistant\Domain\Contracts;

interface AiProviderInterface
{
    /**
     * Send a message to the AI and get a response.
     * @return array ['content' => string, 'tokens' => ['prompt' => int, 'completion' => int, 'total' => int]]
     */
    public function sendMessage(array $messages, array $tools = []): array;
}
