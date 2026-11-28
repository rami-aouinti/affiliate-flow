<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Application\Partners\PartnerService;
use App\Infrastructure\Persistence\CampaignEventStore;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class CampaignEventStoreTest extends KernelTestCase
{
    public function testReplayAndExpectedVersionConflict(): void
    {
        $kernel = self::bootKernel(['environment' => 'test', 'debug' => false]);
        $application = new Application($kernel);
        $tester = new CommandTester($application->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $db->beginTransaction();

        try {
            $partners = new PartnerService($db);
            $merchant = $partners->createMerchant('Event Test');
            $campaign = $partners->createCampaign($merchant, 'Event Campaign', 30, 20);
            $partners->deposit($merchant, $campaign, 100000, 'initial');
            $partners->deposit($merchant, $campaign, 100000, 'initial');
            $partners->transition($merchant, $campaign, 'active');
            $store = new CampaignEventStore($db);
            $state = $store->load($campaign);
            self::assertSame(3, $state->version());
            self::assertSame(100000, $state->balance());
            self::assertSame('active', $state->status());
            $partners->deposit($merchant, $campaign, 500, 'extra');
            $latest = $store->load($campaign);
            self::assertSame(4, $latest->version());
            self::assertSame(100500, $latest->balance());
            $row = $partners->campaign($merchant, $campaign);
            self::assertNotNull($row);
            self::assertSame($latest->balance(), (int) $row['balance_minor']);
            self::assertSame($latest->version(), (int) $row['stream_version']);
            $this->expectException(\LogicException::class);
            $this->expectExceptionMessage('Campaign stream version conflict.');
            $store->append($campaign, $state, 'CampaignStatusChanged', ['status' => 'paused']);
        } finally {
            $db->rollBack();
        }
    }
}
