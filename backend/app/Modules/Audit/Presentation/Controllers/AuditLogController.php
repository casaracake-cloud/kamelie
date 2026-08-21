<?php

namespace App\Modules\Audit\Presentation\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Audit\Application\UseCases\ListAuditLogsUseCase;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    private ListAuditLogsUseCase $listAuditLogsUseCase;

    public function __construct(ListAuditLogsUseCase $listAuditLogsUseCase)
    {
        $this->listAuditLogsUseCase = $listAuditLogsUseCase;
    }

    public function index(Request $request): JsonResponse
    {
        $limit = (int) $request->query('limit', 50);
        $offset = (int) $request->query('offset', 0);

        $logs = $this->listAuditLogsUseCase->execute($limit, $offset);

        $data = array_map(fn ($log) => [
            'id' => $log->getId(),
            'user_id' => $log->getUserId(),
            'action' => $log->getAction(),
            'entity_type' => $log->getEntityType(),
            'entity_id' => $log->getEntityId(),
            'payload' => $log->getPayload(),
            'ip_address' => $log->getIpAddress(),
            'created_at' => $log->getCreatedAt()->format(\DateTimeInterface::ATOM),
        ], $logs);

        return response()->json(['data' => $data]);
    }
}
