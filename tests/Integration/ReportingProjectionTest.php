<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Partners\PartnerService;
use App\Application\Reporting\ReportingProjection;
use App\Application\Reporting\ReportingQuery;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class ReportingProjectionTest extends KernelTestCase
{
    public function testDailyProjectionIsIdempotentAndScoped(): void
    {
        $kernel = self::bootKernel(['environment' => 'test', 'debug' => false]);
        $tester = new CommandTester((new Application($kernel))->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $db->beginTransaction();

        try {
            $merchant = PartnerService::id();
            $publisher = PartnerService::id();
            $campaign = PartnerService::id();
            $offer = PartnerService::id();
            $projection = new ReportingProjection($db);
            $event = [
                'eventId' => PartnerService::id(),
                'schemaVersion' => 1,
                'type' => 'ClickRecorded',
                'recordedAt' => '2026-11-28T10:00:00+00:00',
                'merchant_id' => $merchant,
                'publisher_id' => $publisher,
                'campaign_id' => $campaign,
                'offer_id' => $offer,
            ];
            self::assertTrue($projection->apply($event));
            $revenue = [
                'schemaVersion' => 1,
                'merchantId' => $merchant,
                'publisherId' => $publisher,
                'campaignId' => $campaign,
                'offerId' => $offer,
                'occurredAt' => '2026-11-28T10:01:00+00:00',
            ];
            $projection->apply($revenue + ['eventId' => PartnerService::id(), 'type' => 'ClickValidated']);
            $settled = $revenue + [
                'eventId' => PartnerService::id(),
                'type' => 'ClickSettled',
                'chargeMinor' => 30,
                'publisherMinor' => 20,
                'platformMinor' => 10,
                'currency' => 'EUR',
            ];
            $projection->apply($settled);
            $projection->apply($settled);
            $query = new ReportingQuery($db);
            $rows = $query->daily('publisher', $publisher);
            self::assertCount(1, $rows);
            self::assertSame(1, (int) $rows[0]['recorded']);
            self::assertSame(1, (int) $rows[0]['validated']);
            self::assertSame(1, (int) $rows[0]['settled']);
            self::assertSame(20, (int) $rows[0]['amount_minor']);
            $merchantRows = $query->daily('merchant', $merchant);
            self::assertSame(30, (int) $merchantRows[0]['amount_minor']);
            self::assertSame([], $query->daily('publisher', PartnerService::id()));
        } finally {
            $db->rollBack();
        }
    }
}
