<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MetricsController
{
    #[Route('/metrics', methods: ['GET'])]
    public function metrics(Connection $db): Response
    {
        $lines = [
            '# TYPE affiliate_http_requests_total counter',
            '# TYPE affiliate_http_request_duration_seconds histogram',
        ];
        foreach ($db->iterateAssociative('SELECT * FROM http_metrics ORDER BY route, method, status') as $row) {
            $labels = sprintf('route="%s",method="%s",status="%d"', addcslashes((string) $row['route'], "\\\"\n"), (string) $row['method'], (int) $row['status']);
            $lines[] = 'affiliate_http_requests_total{'.$labels.'} '.$row['requests'];
            foreach (['0.05' => 'bucket_005', '0.25' => 'bucket_025', '1' => 'bucket_1', '5' => 'bucket_5', '+Inf' => 'requests'] as $bound => $column) {
                $lines[] = 'affiliate_http_request_duration_seconds_bucket{'.$labels.',le="'.$bound.'"} '.$row[$column];
            }

            $lines[] = 'affiliate_http_request_duration_seconds_count{'.$labels.'} '.$row['requests'];
            $lines[] = 'affiliate_http_request_duration_seconds_sum{'.$labels.'} '.$row['duration_seconds'];
        }

        $lines[] = '# TYPE affiliate_outbox_pending gauge';
        foreach (['catalog_outbox', 'tracking_outbox', 'revenue_outbox'] as $table) {
            $lines[] = 'affiliate_outbox_pending{stream="'.$table.'"} '.(int) $db->fetchOne('SELECT count(*) FROM '.$table.' WHERE published_at IS NULL');
        }

        return new Response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8', 'Cache-Control' => 'no-store']);
    }
}
