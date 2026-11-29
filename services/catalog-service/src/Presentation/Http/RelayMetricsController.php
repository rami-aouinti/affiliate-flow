<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RelayMetricsController
{
    public function __construct(private readonly Connection $db) {}

    #[Route('/metrics',methods:['GET'])]
    public function metrics(): Response
    {
        $row=$this->db->fetchAssociative("SELECT count(*) AS pending,COALESCE(EXTRACT(EPOCH FROM now()-min(o.created_at)),0) AS oldest
            FROM catalog_outbox o JOIN offers f ON f.id=o.offer_id
            WHERE o.published_at IS NULL AND f.merchant_id<>'00000000-0000-4000-8000-000000000101'");
        $stats=$this->db->fetchAssociative('SELECT confirmed,failures FROM catalog_relay_stats WHERE singleton=true');
        $retry=$this->db->fetchOne('SELECT count(*) FROM catalog_relay_retry');
        $metrics=['catalog_live_outbox_pending'=>['gauge',(int)$row['pending']],
            'catalog_live_outbox_oldest_seconds'=>['gauge',max(0,(float)$row['oldest'])],
            'catalog_live_relay_retry_pending'=>['gauge',(int)$retry],
            'catalog_live_relay_confirmed_total'=>['counter',(int)$stats['confirmed']],
            'catalog_live_relay_failures_total'=>['counter',(int)$stats['failures']]];
        $body='';
        foreach ($metrics as $name=>[$type,$value]) {
            $body.="# TYPE $name $type\n$name $value\n";
        }
        return new Response($body,200,['Content-Type'=>'text/plain; version=0.0.4','Cache-Control'=>'no-store']);
    }
}
