<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Catalog\CatalogService;
use App\Application\Partners\PartnerService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class CatalogServiceTest extends KernelTestCase
{
    public function testIdempotentImportAndAtomicOutbox(): void
    {
        $kernel = self::bootKernel(['environment' => 'test', 'debug' => false]);
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $db->beginTransaction();

        try {
            $merchant = (new PartnerService($db))->createMerchant('Catalog Test');
            $catalog = new CatalogService($db);
            $data = [
                'externalId' => 'test-phone',
                'title' => 'Demo Phone',
                'ean' => '4006381333931',
                'priceMinor' => 49900,
                'currency' => 'EUR',
                'destinationUrl' => 'https://merchant.example/phone',
            ];
            $id = $catalog->upsert($merchant, $data);
            self::assertSame($id, $catalog->upsert($merchant, $data));
            self::assertSame(1, (int) $db->fetchOne('SELECT count(*) FROM catalog_outbox WHERE offer_id = ?', [$id]));
            $data['priceMinor'] = 45000;
            self::assertSame($id, $catalog->upsert($merchant, $data));
            self::assertSame(2, (int) $db->fetchOne('SELECT version FROM offers WHERE id = ?', [$id]));
            self::assertSame(45000, (int) $db->fetchOne('SELECT price_minor FROM offers WHERE id = ?', [$id]));
            self::assertSame(2, (int) $db->fetchOne('SELECT count(*) FROM catalog_outbox WHERE offer_id = ?', [$id]));
            self::assertSame(1, (int) $db->fetchOne("SELECT count(*) FROM catalog_outbox WHERE offer_id = ? AND event_type = 'OfferUpdated'", [$id]));
            $data['priceMinor'] = -1;
            $this->expectException(\InvalidArgumentException::class);
            $catalog->upsert($merchant, $data);
        } finally {
            $db->rollBack();
        }
    }
}
