<?php

declare(strict_types=1);

namespace App\Application\Reporting;

use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ReportExport
{
    /** @param list<array<string, mixed>> $rows */
    public function xlsx(string $role, array $rows): string
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Daily performance');
        $sheet->fromArray(['UTC day', 'Recorded', 'Validated', 'Rejected', 'Settled', 'Unfunded', 'Amount EUR'], null, 'A1');
        foreach ($rows as $index => $row) {
            $sheet->fromArray([(string) $row['day'], (int) $row['recorded'], (int) $row['validated'], (int) $row['rejected'], (int) $row['settled'], (int) $row['unfunded'], (int) $row['amount_minor'] / 100], null, 'A'.($index + 2));
        }

        $sheet->getStyle('A1:G1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:G1')->getFill()->setFillType('solid')->getStartColor()->setRGB('087E70');
        $sheet->freezePane('B2');
        $sheet->setAutoFilter('A1:G'.max(2, count($rows) + 1));
        foreach (range('A', 'G') as $column) {
            $sheet->getColumnDimension($column)->setWidth(19);
        }

        $sheet->getStyle('G2:G'.max(2, count($rows) + 1))->getNumberFormat()->setFormatCode('#,##0.00');
        $book->getProperties()->setTitle('AffiliateFlow '.$role.' report');
        $path = tempnam(sys_get_temp_dir(), 'affiliate-report-');
        if (false === $path) {
            throw new \RuntimeException('Temporary export unavailable.');
        }

        try {
            (new Xlsx($book))->save($path);
            $content = file_get_contents($path);
            if (false === $content) {
                throw new \RuntimeException('Export unavailable.');
            }

            return $content;
        } finally {
            $book->disconnectWorksheets();
            unlink($path);
        }
    }

    /** @param list<array<string, mixed>> $rows */
    public function pdf(string $role, array $rows): string
    {
        $body = '';
        $total = 0;
        foreach ($rows as $row) {
            $total += (int) $row['amount_minor'];
            $body .= '<tr><td>'.htmlspecialchars((string) $row['day'], ENT_QUOTES, 'UTF-8').'</td><td>'.(int) $row['recorded'].'</td><td>'.(int) $row['validated'].'</td><td>'.(int) $row['rejected'].'</td><td>'.(int) $row['settled'].'</td><td>'.(int) $row['unfunded'].'</td><td>'.number_format((int) $row['amount_minor'] / 100, 2, '.', '').'</td></tr>';
        }

        $title = 'merchant' === $role ? 'Advertising spend' : 'Publisher earnings';
        $html = '<html><head><meta charset="UTF-8"><style>@page{margin:34px}body{font-family:DejaVu Sans,sans-serif;color:#18364e;font-size:10px}h1{font-size:25px;margin-bottom:5px}h2{font-size:17px;color:#087e70}p{color:#64748b}table{width:100%;border-collapse:collapse}th{background:#087e70;color:white}td,th{padding:8px;border-bottom:1px solid #dfe7ec;text-align:right}td:first-child,th:first-child{text-align:left}thead{display:table-header-group}tr{page-break-inside:avoid}</style></head><body><p>AFFILIATEFLOW / BUSINESS INTELLIGENCE</p><h1>'.$title.'</h1><p>Synthetic CPC reporting | Generated '.gmdate('Y-m-d H:i').' UTC | Up to 90 populated reporting days</p><h2>Total EUR '.number_format($total / 100, 2, '.', '').'</h2><table><thead><tr><th>UTC day</th><th>Recorded</th><th>Validated</th><th>Rejected</th><th>Settled</th><th>Unfunded</th><th>EUR</th></tr></thead><tbody>'.$body.'</tbody></table><p>Event-day counts; not click cohorts. No real payments.</p></body></html>';
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return $pdf->output();
    }
}
