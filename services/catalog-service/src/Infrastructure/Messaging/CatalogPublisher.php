<?php

declare(strict_types=1);

namespace App\Infrastructure\Messaging;

final class CatalogPublisher
{
    public function __construct(
        private readonly string $host,
        private readonly string $user,
        private readonly string $password,
    ) {
    }

    public function publish(string $id, string $type, string $payload, bool $live = false): void
    {
        $event = json_decode($payload, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($event) || ($event['eventId'] ?? null) !== $id || ($event['type'] ?? null) !== $type
            || !in_array($type, ['OfferCreated','OfferUpdated'], true)
            || ($event['schemaVersion'] ?? null) !== 1
            || !\AffiliateFlow\Core\EventIdentifier::valid($event['merchantId'] ?? null)
            || $live === (($event['merchantId'] ?? null) === '00000000-0000-4000-8000-000000000101')) {
            throw new \RuntimeException('Invalid catalog event or publication mode.');
        }
        $exchangeName = $live ? 'affiliate.catalog' : 'affiliate.catalog.shadow';
        $bindings = $live ? ['catalog.search'=>['OfferCreated','OfferUpdated'],'catalog.search.v2'=>['OfferCreated','OfferUpdated']] : ['catalog.shadow.audit'=>['OfferCreated','OfferUpdated']];
        (new \AffiliateFlow\Core\Infrastructure\Messaging\ConfirmedPublisher($this->host,$this->user,$this->password))->publish($exchangeName,$id,$type,$payload,$bindings);
    }
}
