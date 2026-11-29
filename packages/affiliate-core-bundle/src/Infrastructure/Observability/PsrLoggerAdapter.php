<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Observability;

use AffiliateFlow\Core\Application\Port\Logger;
use Psr\Log\LoggerInterface;

final readonly class PsrLoggerAdapter implements Logger
{
    public function __construct(private LoggerInterface $logger) {}
    public function log(string $level,string $event,array $context=[]): void
    {
        $safe=array_intersect_key($context,array_flip(['request_id','trace_id','service','route','status','duration_ms','event_id']));
        $this->logger->log($level,$event,array_filter($safe,'is_scalar'));
    }
}
