<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Domain\Event;

use AffiliateFlow\Core\Domain\Identity\Uuid;

final readonly class EventEnvelope implements \JsonSerializable
{
    public function __construct(public string $eventId,public string $type,public int $schemaVersion,public string $aggregateId,public int $version,public array $data)
    {
        if (!Uuid::valid($eventId)||!Uuid::valid($aggregateId)||$type===''||$schemaVersion<1||$version<1) { throw new \InvalidArgumentException('Invalid envelope.'); }
    }

    public function jsonSerialize(): array
    {
        return ['eventId'=>$this->eventId,'type'=>$this->type,'schemaVersion'=>$this->schemaVersion,'aggregateId'=>$this->aggregateId,'version'=>$this->version,'data'=>$this->data];
    }
}
