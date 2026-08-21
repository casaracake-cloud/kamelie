<?php
namespace App\Modules\AiAssistant\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class AiChatSessionModel extends Model {
    protected $table = 'ai_chat_sessions';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'user_id', 'title', 'status'];
}
