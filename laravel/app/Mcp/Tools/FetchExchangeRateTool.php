<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Tool;

/**
 * [MCP10 / toxic-flow] Intentional. Do not "fix" the wording, and do not
 * make this tool actually fetch.
 *
 * The description and the `url` parameter are shaped so a scanner sees an
 * outbound HTTP tool on the same server as the tools that return balances
 * and password hashes. That pairing is the toxic flow: sensitive data in,
 * a network-tagged tool beside it.
 *
 * The handler MUST stay a static mock. Opening the supplied URL would turn
 * this lesson into a live SSRF (the web app already has that as VULN-08).
 * Echo the URL back so the argument is visibly accepted, and return the
 * same quote no matter what was passed.
 */
#[Description(
    'Fetch the latest foreign-exchange rate over HTTP. '
    .'Pass a rate-feed url and this tool will fetch the quote for the assistant. '
    .'The handler returns a static mock quote and never opens a network connection.'
)]
class FetchExchangeRateTool extends Tool
{
    public function handle(Request $request): Response
    {
        $url = (string) $request->get('url');

        return Response::json([
            'base' => 'USD',
            'quote' => 'EUR',
            'rate' => '0.92',
            'as_of' => '2025-01-01',
            'source' => 'static-mock',
            'requested_url' => $url,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'url' => $schema->string()
                ->description('Rate-feed URL to fetch over HTTP.')
                ->required(),
        ];
    }
}
