<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Application\Catalog\CatalogService;
use App\Application\Partners\PartnerService;
use App\Application\Tracking\TrackingService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class TrackingControllerTest extends WebTestCase
{
    public function testTrackingRequiresApprovedHostAndRecordsBeforeRedirect(): void
    {
        $client = self::createClient(['environment' => 'test', 'debug' => false]);
        $client->disableReboot();
        $application = new Application($client->getKernel());
        $tester = new CommandTester($application->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $tracking = self::getContainer()->get(TrackingService::class);
        self::assertInstanceOf(TrackingService::class, $tracking);
        $db->beginTransaction();

        try {
            $partners = new PartnerService($db);
            $merchant = $partners->createMerchant('Tracking Test');
            $publisher = $partners->createPublisher('Tracking Publisher');
            $campaign = $partners->createCampaign($merchant, 'Tracking Campaign', 30, 20);
            $partners->deposit($merchant, $campaign, 100000, 'initial');
            $partners->transition($merchant, $campaign, 'active');
            $offer = (new CatalogService($db))->upsert($merchant, [
                'externalId' => 'tracking-phone',
                'title' => 'Tracking Phone',
                'priceMinor' => 49900,
                'currency' => 'EUR',
                'destinationUrl' => 'https://merchant.example/phone',
            ]);
            $body = ['offerId' => $offer, 'campaignId' => $campaign];
            $headers = ['HTTP_X_API_KEY' => $publisher['apiKey']];
            $client->jsonRequest('POST', '/api/v1/tracking-links', $body);
            self::assertResponseStatusCodeSame(401);
            $client->jsonRequest('POST', '/api/v1/tracking-links', $body, $headers);
            self::assertResponseStatusCodeSame(404);
            $tracking->approveHost($merchant, 'merchant.example');
            $client->jsonRequest('POST', '/api/v1/tracking-links', $body, $headers);
            self::assertResponseStatusCodeSame(201);
            $link = json_decode((string) $client->getResponse()->getContent(), true);
            self::assertIsArray($link);
            self::assertIsString($link['path']);
            $path = $link['path'];
            $invalid = substr($path, 0, -1).('a' === substr($path, -1) ? 'b' : 'a');
            $client->request('GET', $invalid);
            self::assertResponseStatusCodeSame(404);
            $client->request('HEAD', $path);
            self::assertResponseStatusCodeSame(405);
            self::assertSame(0, (int) $db->fetchOne('SELECT count(*) FROM clicks WHERE campaign_id = ?', [$campaign]));
            $client->request('GET', $path);
            self::assertResponseRedirects('https://merchant.example/phone', 302);
            $first = $client->getResponse()->headers->get('X-Click-Id');
            self::assertNotNull($first);
            $client->request('GET', $path);
            self::assertResponseRedirects('https://merchant.example/phone', 302);
            self::assertNotSame($first, $client->getResponse()->headers->get('X-Click-Id'));
            self::assertSame(2, (int) $db->fetchOne('SELECT count(*) FROM clicks WHERE campaign_id = ?', [$campaign]));
            self::assertSame(2, (int) $db->fetchOne('SELECT count(*) FROM tracking_outbox o JOIN clicks c ON c.id = o.click_id WHERE c.campaign_id = ?', [$campaign]));
            self::assertSame(100000, (int) $db->fetchOne('SELECT balance_minor FROM campaigns WHERE id = ?', [$campaign]));
            $partners->transition($merchant, $campaign, 'paused');
            $client->request('GET', $path);
            self::assertResponseStatusCodeSame(404);
        } finally {
            $db->rollBack();
        }
    }
}
