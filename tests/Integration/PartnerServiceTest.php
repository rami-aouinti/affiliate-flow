<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Partners\PartnerService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class PartnerServiceTest extends KernelTestCase
{
    public function testCampaignAndPublisherLifecycle(): void
    {
        $kernel = self::bootKernel(['environment' => 'test', 'debug' => false]);
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));

        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $db->beginTransaction();

        try {
            $service = new PartnerService($db);
            $merchant = $service->createMerchant('Demo Merchant');
            $other = $service->createMerchant('Other Merchant');
            $publisher = $service->createPublisher('Demo Publisher');
            self::assertSame($publisher['id'], $service->publisherId($publisher['apiKey']));
            $newKey = $service->rotateKey($publisher['id'], $publisher['apiKey']);
            self::assertNotNull($newKey);
            self::assertNull($service->publisherId($publisher['apiKey']));
            self::assertSame($publisher['id'], $service->publisherId($newKey));

            $campaign = $service->createCampaign($merchant, 'Demo Campaign', 30, 20);
            self::assertNull($service->campaign($other, $campaign));
            $service->deposit($merchant, $campaign, 100000, 'deposit-001');
            $service->deposit($merchant, $campaign, 100000, 'deposit-001');
            $service->transition($merchant, $campaign, 'active');
            $row = $service->campaign($merchant, $campaign);
            self::assertNotNull($row);
            self::assertSame(100000, (int) $row['balance_minor']);
            self::assertSame('active', $row['status']);
            $service->transition($merchant, $campaign, 'paused');
            $service->transition($merchant, $campaign, 'closed');
            $this->expectException(\LogicException::class);
            $service->deposit($merchant, $campaign, 100, 'deposit-002');
        } finally {
            $db->rollBack();
        }
    }
}
