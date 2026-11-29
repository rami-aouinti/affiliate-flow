<?php

declare(strict_types=1);

use App\Application\Search\SearchProjection;
use Doctrine\DBAL\DriverManager;

require dirname(__DIR__).'/vendor/autoload.php';

$db = DriverManager::getConnection(['driver' => 'pdo_pgsql', 'host' => 'invalid.invalid']);
$projection = new SearchProjection($db);
$valid = [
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
foreach (['eventId' => 'invalid', 'type' => 'Unknown', 'schemaVersion' => 2, 'version' => 0, 'price_minor' => -1, 'currency' => 'USD', 'title' => '', 'ean' => '123'] as $field => $value) {
    try {
        $projection->apply(array_replace($valid, [$field => $value]));
        throw new RuntimeException('Expected validation failure: '.$field);
    } catch (InvalidArgumentException) {
        echo 'PASS '.$field.PHP_EOL;
    }
}
