<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Application\Partners\PartnerService;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

final class PartnerControllerTest extends WebTestCase
{
    public function testAuthenticatedCampaignAndPublisherEndpoints(): void
    {
        $client = self::createClient(['environment' => 'test', 'debug' => false]);
        $client->disableReboot();
        $application = new Application($client->getKernel());
        $tester = new CommandTester($application->find('app:migrate'));
        self::assertSame(0, $tester->execute([]));
        $db = self::getContainer()->get(Connection::class);
        self::assertInstanceOf(Connection::class, $db);
        $db->beginTransaction();

        try {
            $partners = new PartnerService($db);
            $merchant = $partners->registerMerchant('HTTP Merchant');
            $other = $partners->registerMerchant('Other HTTP Merchant');
            $publisher = $partners->createPublisher('HTTP Publisher');
            $client->request('GET', '/api/v1/publishers/me');
            self::assertResponseStatusCodeSame(401);
            $client->request('GET', '/api/v1/publishers/me', [], [], ['HTTP_X_API_KEY' => $publisher['apiKey']]);
            self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', '/api/v1/campaigns', [
                'name' => 'HTTP campaign',
                'cpcMinor' => 30,
                'publisherMinor' => 20,
            ], ['HTTP_X_API_KEY' => $merchant['apiKey']]);
            self::assertResponseStatusCodeSame(201);
            $body = json_decode((string) $client->getResponse()->getContent(), true);
            self::assertIsArray($body);
            $path = '/api/v1/campaigns/'.$body['id'];
            $client->request('GET', $path, [], [], ['HTTP_X_API_KEY' => $other['apiKey']]);
            self::assertResponseStatusCodeSame(404);
            $headers = ['HTTP_X_API_KEY' => $merchant['apiKey'], 'HTTP_IDEMPOTENCY_KEY' => 'http-test'];
            $client->jsonRequest('POST', $path.'/deposits', ['amountMinor' => 1000], $headers);
            self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', $path.'/deposits', ['amountMinor' => 1000], $headers);
            self::assertResponseIsSuccessful();
            $client->jsonRequest('POST', $path.'/deposits', ['amountMinor' => 2000], $headers);
            self::assertResponseStatusCodeSame(409);
            $client->jsonRequest('POST', $path.'/status', ['status' => 'active'], $headers);
            self::assertResponseIsSuccessful();
            $client->request('GET', $path, [], [], ['HTTP_X_API_KEY' => $merchant['apiKey']]);
            self::assertResponseIsSuccessful();
            $row = json_decode((string) $client->getResponse()->getContent(), true);
            self::assertIsArray($row);
            self::assertSame(1000, (int) $row['balance_minor']);
            self::assertSame('active', $row['status']);
            $client->request('POST', '/api/v1/publishers/me/rotate-key', [], [], ['HTTP_X_API_KEY' => $publisher['apiKey']]);
            self::assertResponseIsSuccessful();
            $client->request('GET', '/api/v1/publishers/me', [], [], ['HTTP_X_API_KEY' => $publisher['apiKey']]);
            self::assertResponseStatusCodeSame(401);
        } finally {
            $db->rollBack();
        }
    }
}
