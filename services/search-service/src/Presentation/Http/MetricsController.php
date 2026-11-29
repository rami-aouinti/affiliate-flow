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
        $lines = [];
        try {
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
