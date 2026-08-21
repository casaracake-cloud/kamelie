<?php
namespace App\Modules\AiAssistant\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class AiChatMessageModel extends Model {
    protected $table = 'ai_chat_messages';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'session_id', 'role', 'content', 'skill_used'];
}
