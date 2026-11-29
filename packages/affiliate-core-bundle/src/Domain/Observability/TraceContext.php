<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Domain\Observability;

final readonly class TraceContext
{
    public function __construct(public string $traceId,public string $spanId,public string $flags,public ?string $parentSpanId=null) {}

    public static function fromHeader(?string $header): self
    {
        if ($header!==null && preg_match('/^00-([0-9a-f]{32})-([0-9a-f]{16})-([0-9a-f]{2})$/D',$header,$m) && $m[1]!==str_repeat('0',32) && $m[2]!==str_repeat('0',16)) {
            return new self($m[1],bin2hex(random_bytes(8)),$m[3],$m[2]);
        }
        return new self(bin2hex(random_bytes(16)),bin2hex(random_bytes(8)),'00');
    }

    public function header(): string { return '00-'.$this->traceId.'-'.$this->spanId.'-'.$this->flags; }
}
