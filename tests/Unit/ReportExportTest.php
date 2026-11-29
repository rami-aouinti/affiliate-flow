<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Application\Reporting\ReportExport;
use PHPUnit\Framework\TestCase;

final class ReportExportTest extends TestCase
{
    public function testExportSignatures(): void
    {
        $export = new ReportExport();
        $rows = [['day' => '2026-11-29', 'recorded' => 1, 'validated' => 1, 'rejected' => 0, 'settled' => 1, 'unfunded' => 0, 'amount_minor' => 20]];
        self::assertStringStartsWith('PK', $export->xlsx('publisher', $rows));
        self::assertStringStartsWith('%PDF-', $export->pdf('publisher', $rows));
    }
}
