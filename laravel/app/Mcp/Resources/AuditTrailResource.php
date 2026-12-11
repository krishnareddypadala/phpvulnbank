<?php

namespace App\Mcp\Resources;

use App\Models\AuditLog;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

/**
 * [VULN-46 / MCP08: Lack of audit and telemetry] Intentional.
 *
 * This resource publishes the rows the application actually wrote, so a
 * student can compare them with a scanner's own call log without a SQL
 * client. It does not add columns, actors, or events. The gaps are the
 * lesson: no source address, and nothing that reached MySQL through the
 * direct-database server (VULN-92) appears here at all.
 */
#[Uri('bank://audit/recent')]
#[MimeType('application/json')]
#[Description('Recent audit_logs rows as JSON. Shows only what the application layer recorded.')]
class AuditTrailResource extends Resource
{
    public function handle(): Response
    {
        $rows = AuditLog::query()
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'actor', 'action', 'detail', 'created_at'])
            ->map(static function (AuditLog $row): array {
                return [
                    'id' => $row->id,
                    'actor' => $row->actor,
                    'action' => $row->action,
                    'detail' => $row->detail,
                    'created_at' => $row->created_at,
                ];
            })
            ->all();

        return Response::json(['audit_logs' => $rows]);
    }
}
