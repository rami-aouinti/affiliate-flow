<?php

declare(strict_types=1);

use App\Application\Search\SearchProjection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchProjectionTest extends TestCase
{
    public static function invalidEvents(): iterable
    {
        yield 'uuid' => ['eventId', 'invalid'];
        yield 'type' => ['type', 'Unknown'];
        yield 'schema' => ['schemaVersion', 2];
        yield 'version' => ['version', 0];
        yield 'price' => ['price_minor', -1];
        yield 'currency' => ['currency', 'USD'];
        yield 'title' => ['title', ''];
        yield 'ean' => ['ean', '123'];
    }

    #[DataProvider('invalidEvents')]
    public function testRejectsInvalidEvent(string $field, mixed $value): void
    {
        $db = DriverManager::getConnection(['driver' => 'pdo_pgsql', 'host' => 'invalid.invalid']);
        $projection = new SearchProjection($db);
        $event = [
            'eventId' => '00000000-0000-4000-8000-000000000001',
            'offerId' => '00000000-0000-4000-8000-000000000002',
            'merchantId' => '00000000-0000-4000-8000-000000000003',
            'type' => 'OfferCreated',
            'schemaVersion' => 1,
            'version' => 1,
            'price_minor' => 100,
            'currency' => 'EUR',
            'title' => 'Demo',
        ];
        $event[$field] = $value;
        $this->expectException(InvalidArgumentException::class);
        $projection->apply($event);
    }
}
