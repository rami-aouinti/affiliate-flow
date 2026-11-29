<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Catalog\CatalogService;
use App\Application\Partners\PartnerService;
use App\Application\Revenue\SettlementService;
use App\Application\Tracking\TrackingService;
use App\Application\Webhook\Webhooks;
use App\Infrastructure\Messaging\WebhookTransport;
use App\Infrastructure\Persistence\CampaignEventStore;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class SettlementServiceTest extends KernelTestCase
{
    public function testSettlementIsBalancedAndIdempotent(): void
    {
        $kernel = self::bootKernel(['environment' => 'test', 'debug' => false]);
        $tester = new CommandTester((new Application($kernel))->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $tracking = self::getContainer()->get(TrackingService::class);
        self::assertInstanceOf(TrackingService::class, $tracking);
        $db->beginTransaction();

        try {
            $partners = new PartnerService($db);
            $merchant = $partners->createMerchant('Settlement Merchant');
            $publisher = $partners->createPublisher('Settlement Publisher');
            $campaign = $partners->createCampaign($merchant, 'Settlement Campaign', 30, 20);
            $partners->deposit($merchant, $campaign, 30, 'initial');
            $partners->transition($merchant, $campaign, 'active');
            $offer = (new CatalogService($db))->upsert($merchant, [
                'externalId' => 'settlement-phone',
                'title' => 'Settlement Phone',
                'priceMinor' => 49900,
                'currency' => 'EUR',
                'destinationUrl' => 'https://merchant.example/phone',
            ]);
            $tracking->approveHost($merchant, 'merchant.example');
            $link = $tracking->createLink($publisher['id'], $offer, $campaign);
            $token = substr($link['path'], 3);
            $first = $tracking->record($token)['clickId'];
            $second = $tracking->record($token)['clickId'];
            $third = $tracking->record($token)['clickId'];
            $store = new CampaignEventStore($db);
            $webhooks = new Webhooks($db, new WebhookTransport('hooks.example.com'));
            $endpoint = $webhooks->create($merchant, 'https://hooks.example.com/settlement');
            $service = new SettlementService($db, $store, $webhooks);
            self::assertSame('rejected', $service->decide($third, false, 'demo-invalid'));
            self::assertSame(30, $store->load($campaign)->balance());
            self::assertSame('settled', $service->decide($first, true, 'demo-reviewed'));
            $service->decide($first, true, 'demo-reviewed');
            self::assertSame(0, $store->load($campaign)->balance());
            self::assertSame(1, (int) $db->fetchOne('SELECT count(*) FROM settlements WHERE click_id = ?', [$first]));
            self::assertSame('unfunded', $service->decide($second, true, 'demo-reviewed'));
            self::assertSame(0, $store->load($campaign)->balance());
            self::assertSame(4, $store->load($campaign)->version());
            $row = $db->fetchAssociative('SELECT * FROM settlements WHERE click_id = ?', [$first]);
            self::assertIsArray($row);
            self::assertSame(30, (int) $row['charge_minor']);
            self::assertSame(20, (int) $row['publisher_minor']);
            self::assertSame(10, (int) $row['platform_minor']);
            self::assertSame(1, (int) $db->fetchOne('SELECT count(*) FROM settlements WHERE campaign_id = ?', [$campaign]));
            self::assertSame(2, (int) $db->fetchOne('SELECT count(*) FROM revenue_outbox WHERE click_id = ?', [$first]));
            self::assertSame(1, (int) $db->fetchOne('SELECT count(*) FROM webhook_deliveries WHERE endpoint_id = ?', [$endpoint['id']]));
            $delivery = $db->fetchAssociative('SELECT status, body, attempts FROM webhook_deliveries WHERE endpoint_id = ?', [$endpoint['id']]);
            self::assertIsArray($delivery);
            self::assertSame('pending', $delivery['status']);
            self::assertSame(0, (int) $delivery['attempts']);
            $payload = json_decode((string) $delivery['body'], true, 512, JSON_THROW_ON_ERROR);
            self::assertIsArray($payload);
            self::assertSame('ClickSettled', $payload['type']);
            self::assertSame($first, $payload['clickId']);
            self::assertSame(30, $payload['chargeMinor']);
            self::assertArrayNotHasKey('publisherMinor', $payload);
            $this->expectException(\LogicException::class);
            $service->decide($first, false, 'conflicting');
        } finally {
            $db->rollBack();
        }
    }
}
