<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Observability;

final class TelemetryExporter
{
    public function __construct(private readonly string $endpoint, private readonly string $serviceName)
    {
    }

    /** @param array<string, mixed> $payload */
    private function send(string $signal, array $payload): void
    {
        if ('' === $this->endpoint) {
            return;
        }

        try {
            $context = stream_context_create(['http' => [
                'method' => 'POST',
                'header' => 'Content-Type: application/json',
                'content' => json_encode($payload, JSON_THROW_ON_ERROR),
                'timeout' => 0.2,
                'follow_location' => 0,
            ]]);
            @file_get_contents(rtrim($this->endpoint, '/').'/v1/'.$signal, false, $context);
        } catch (\Exception) {
            // Telemetry is best effort, never a business dependency.
        }
    }

    public function record(string $traceId, string $spanId, string $parentId, string $route, string $method, int $status, float $start, float $end, string $requestId): void
    {
        if ('' === $this->endpoint) {
            return;
        }

        $resource = ['attributes' => [['key' => 'service.name', 'value' => ['stringValue' => $this->serviceName]]]];
        $attributes = [
            ['key' => 'http.route', 'value' => ['stringValue' => $route]],
            ['key' => 'http.request.method', 'value' => ['stringValue' => $method]],
            ['key' => 'http.response.status_code', 'value' => ['intValue' => (string) $status]],
            ['key' => 'request.id', 'value' => ['stringValue' => $requestId]],
        ];
        $span = [
            'traceId' => $traceId,
            'spanId' => $spanId,
            'name' => $method.' '.$route,
            'kind' => 2,
            'startTimeUnixNano' => sprintf('%.0f', $start * 1000000000),
            'endTimeUnixNano' => sprintf('%.0f', $end * 1000000000),
            'attributes' => $attributes,
            'status' => ['code' => $status >= 500 ? 2 : 0],
        ];
        if ('' !== $parentId) {
            $span['parentSpanId'] = $parentId;
        }

        $this->send('traces', ['resourceSpans' => [['resource' => $resource, 'scopeSpans' => [['scope' => ['name' => 'affiliate.http'], 'spans' => [$span]]]]]]);
        $this->send('logs', ['resourceLogs' => [['resource' => $resource, 'scopeLogs' => [['scope' => ['name' => 'affiliate.http'], 'logRecords' => [[
            'timeUnixNano' => sprintf('%.0f', $end * 1000000000),
            'severityNumber' => $status >= 500 ? 17 : 9,
            'body' => ['stringValue' => 'http.request'],
            'traceId' => $traceId,
            'spanId' => $spanId,
            'attributes' => $attributes,
        ]]]]]]]);
    }
}
