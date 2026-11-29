<?php

declare(strict_types=1);

namespace App\Infrastructure\Observability;

use Doctrine\DBAL\Connection;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final class HttpMetricsSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly Connection $db,
        private readonly TelemetryExporter $telemetry,
    ) {
    }

    /** @return array<string, array{string, int}> */
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['start', 100],
            KernelEvents::RESPONSE => ['finish', -100],
        ];
    }

    public function start(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $request->attributes->set('_metrics_start', microtime(true));
        $parent = $request->headers->get('traceparent', '');
        $valid = preg_match('/^00-([0-9a-f]{32})-([0-9a-f]{16})-[0-9a-f]{2}$/D', $parent, $parts)
            && str_repeat('0', 32) !== $parts[1] && str_repeat('0', 16) !== $parts[2];
        $request->attributes->set('_trace_id', $valid ? $parts[1] : bin2hex(random_bytes(16)));
        $request->attributes->set('_parent_span_id', $valid ? $parts[2] : '');
        $request->attributes->set('_span_id', bin2hex(random_bytes(8)));
        $id = $request->headers->get('X-Request-Id', '');
        $request->attributes->set('_correlation_id', preg_match('/^[a-zA-Z0-9-]{1,64}$/D', $id) ? $id : bin2hex(random_bytes(16)));
    }

    public function finish(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        $response = $event->getResponse();
        $response->headers->set('X-Request-Id', (string) $request->attributes->get('_correlation_id'));
        if ('/metrics' === $request->getPathInfo() || str_starts_with($request->getPathInfo(), '/health/')) {
            return;
        }

        $duration = max(0.0, microtime(true) - (float) $request->attributes->get('_metrics_start', microtime(true)));
        $route = substr((string) $request->attributes->get('_route', 'unmatched'), 0, 160);
        $method = in_array($request->getMethod(), ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'HEAD', 'OPTIONS'], true) ? $request->getMethod() : 'OTHER';
        $status = $response->getStatusCode();
        try {
            $this->db->executeStatement(
                'INSERT INTO http_metrics VALUES (?, ?, ?, 1, ?, ?, ?, ?, ?)
                ON CONFLICT (route, method, status) DO UPDATE SET
                requests = http_metrics.requests + 1,
                duration_seconds = http_metrics.duration_seconds + EXCLUDED.duration_seconds,
                bucket_005 = http_metrics.bucket_005 + EXCLUDED.bucket_005,
                bucket_025 = http_metrics.bucket_025 + EXCLUDED.bucket_025,
                bucket_1 = http_metrics.bucket_1 + EXCLUDED.bucket_1,
                bucket_5 = http_metrics.bucket_5 + EXCLUDED.bucket_5',
                [$route, $method, $status, $duration, (int) ($duration <= 0.05), (int) ($duration <= 0.25), (int) ($duration <= 1), (int) ($duration <= 5)],
            );
        } catch (\Exception) {
            // Monitoring failure must not change the business response.
        }

        $traceId = (string) $request->attributes->get('_trace_id');
        $response->headers->set('X-Trace-Id', $traceId);
        $this->telemetry->record($traceId, (string) $request->attributes->get('_span_id'), (string) $request->attributes->get('_parent_span_id'), $route, $method, $status, (float) $request->attributes->get('_metrics_start'), microtime(true), (string) $request->attributes->get('_correlation_id'));

        error_log((string) json_encode([
            'trace_id' => $traceId,
            'event' => 'http.request',
            'request_id' => $request->attributes->get('_correlation_id'),
            'route' => $route,
            'method' => $method,
            'status' => $status,
            'duration_ms' => round($duration * 1000, 2),
        ], JSON_UNESCAPED_SLASHES));
    }
}
