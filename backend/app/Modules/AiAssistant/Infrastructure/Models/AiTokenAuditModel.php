<?php
namespace App\Modules\AiAssistant\Infrastructure\Models;
use Illuminate\Database\Eloquent\Model;
class AiTokenAuditModel extends Model {
    protected $table = 'ai_token_audits';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['id', 'company_id', 'user_id', 'session_id', 'provider', 'model', 'prompt_tokens', 'completion_tokens', 'total_tokens', 'estimated_cost', 'response_time_ms'];
}
