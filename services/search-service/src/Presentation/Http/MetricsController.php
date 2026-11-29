<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MetricsController
{
    public function __construct(private readonly Connection $db)
    {
    }

    #[Route('/metrics', methods: ['GET'])]
    public function metrics(): Response
    {
        $metrics = [
            'affiliate_search_offers' => 'SELECT count(*) FROM search_offers',
            'affiliate_search_events' => 'SELECT count(*) FROM search_inbox',
            'affiliate_search_index_pending' => 'SELECT count(*) FROM search_index_pending',
            'affiliate_search_history_snapshots' => 'SELECT count(*) FROM search_price_history',
            'affiliate_search_merchants' => 'SELECT count(*) FROM search_merchant_names',
            'affiliate_search_index_oldest_pending_seconds' => 'SELECT COALESCE(GREATEST(0, EXTRACT(EPOCH FROM now()-min(queued_at))),0) FROM search_index_pending',
        ];
        try {
            $lines = [
                '# TYPE affiliate_search_http_requests_total counter',
                '# TYPE affiliate_search_http_request_duration_seconds histogram',
            ];
            foreach ($this->db->iterateAssociative('SELECT * FROM http_metrics ORDER BY route, method, status') as $row) {
                $labels = sprintf('route="%s",method="%s",status="%d"', addcslashes((string) $row['route'], "\\\"\n"), (string) $row['method'], (int) $row['status']);
                $lines[] = 'affiliate_search_http_requests_total{'.$labels.'} '.$row['requests'];
                foreach (['0.05' => 'bucket_005', '0.25' => 'bucket_025', '1' => 'bucket_1', '5' => 'bucket_5', '+Inf' => 'requests'] as $bound => $column) {
                    $lines[] = 'affiliate_search_http_request_duration_seconds_bucket{'.$labels.',le="'.$bound.'"} '.$row[$column];
                }

                $lines[] = 'affiliate_search_http_request_duration_seconds_count{'.$labels.'} '.$row['requests'];
                $lines[] = 'affiliate_search_http_request_duration_seconds_sum{'.$labels.'} '.$row['duration_seconds'];
            }



            foreach ($metrics as $name => $sql) {
                $lines[] = '# TYPE '.$name.' gauge';
                $lines[] = $name.' '.(float) $this->db->fetchOne($sql);
            }
        } catch (\Exception) {
            return new Response('Metrics unavailable', 503);
        }

        return new Response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; version=0.0.4; charset=utf-8', 'Cache-Control' => 'no-store']);
    }
}
