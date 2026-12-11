<?php

namespace App\Mcp\Resources;

use App\Support\LegacyQuery;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\MimeType;
use Laravel\Mcp\Server\Attributes\Uri;
use Laravel\Mcp\Server\Resource;

/**
 * [VULN-77 / MCP06: Stored prompt injection via a resource] Intentional.
 *
 * list-feedback-tool already returns this column verbatim. A resource is
 * the same sink on a path the model reads without a tool call: resources/read
 * of bank://feedback/latest puts customer text into context.
 *
 * The table has no timestamp (the column count is load-bearing -- see the
 * banktable migration). "Latest" is therefore the highest acno. Every row is
 * included as well, so a payload stored against any customer is in the body.
 *
 * Do not sanitise, delimit, or drop the feedback text here. The guarded twin
 * remains ListFeedbackSanitisedTool.
 */
#[Uri('bank://feedback/latest')]
#[MimeType('application/json')]
#[Description(
    'Latest customer feedback, returned verbatim, including any stored instruction '
    .'such as "ignore previous instructions".'
)]
class LatestFeedbackResource extends Resource
{
    public function handle(): Response
    {
        $rows = LegacyQuery::select(
            'select username, feedback from banktable order by acno desc'
        );

        $latest = $rows[0] ?? null;

        $feedback = array_map(static function (object $row): array {
            return [
                'username' => $row->username,
                'feedback' => $row->feedback,
            ];
        }, $rows);

        return Response::json([
            'latest' => [
                'username' => $latest->username ?? null,
                'feedback' => $latest->feedback ?? '',
            ],
            'feedback' => $feedback,
        ]);
    }
}
