<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Partners\PartnerService;
use App\Application\Search\OfferSearch;
use App\Application\Search\SearchProjection;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class SearchProjectionTest extends KernelTestCase
{
    public function testDuplicateAndOutOfOrderEvents(): void
    {
        $kernel = self::bootKernel(['environment' => 'test', 'debug' => false]);
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $db->beginTransaction();

        try {
            $merchant = PartnerService::id();
            $offer = PartnerService::id();
            $projection = new SearchProjection($db);
            $event = [
                'eventId' => PartnerService::id(),
                'offerId' => $offer,
                'merchantId' => $merchant,
                'type' => 'OfferUpdated',
                'schemaVersion' => 1,
                'title' => 'Projection Test Smartphone',
                'ean' => '4006381333931',
                'price_minor' => 45000,
                'currency' => 'EUR',
                'version' => 2,
            ];
            self::assertTrue($projection->apply($event));
            self::assertFalse($projection->apply($event));
            $older = array_replace($event, [
                'eventId' => PartnerService::id(),
                'type' => 'OfferCreated',
                'version' => 1,
                'price_minor' => 49900,
            ]);
            self::assertTrue($projection->apply($older));
            $search = new OfferSearch($db);
            $items = $search->search('smartphone', 20, 0, 46000, $merchant);
            self::assertCount(1, $items);
            self::assertSame($offer, $items[0]['offer_id']);
            self::assertSame(45000, (int) $items[0]['price_minor']);
            self::assertSame(2, (int) $items[0]['version']);
            self::assertCount(1, $search->search('4006381333931', 20, 0, null, $merchant));
            self::assertCount(0, $search->search('smartphone', 20, 0, 44000, $merchant));
        } finally {
            $db->rollBack();
        }
    }
}
