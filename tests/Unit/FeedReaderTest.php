<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Infrastructure\Import\FeedReader;
use PHPUnit\Framework\TestCase;

final class FeedReaderTest extends TestCase
{
    public function testFormatsNormalizeSameOffer(): void
    {
        $reader = new FeedReader();
        $base = dirname(__DIR__, 2).'/fixtures/catalog.';
        $csv = iterator_to_array($reader->read($base.'csv'), false);
        $json = iterator_to_array($reader->read($base.'json'), false);
        $xml = iterator_to_array($reader->read($base.'xml'), false);
        self::assertCount(3, $csv);
        self::assertSame($csv[0], $json[0]);
        self::assertSame($csv[0], $xml[0]);
    }
}
