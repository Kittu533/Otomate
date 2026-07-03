<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\OwnerTrendService;
use App\Services\SimpleXlsxExportService;
use Illuminate\Http\Response;

class TrendExportController extends Controller
{
    public function __invoke(
        OwnerTrendService $ownerTrendService,
        SimpleXlsxExportService $xlsxExportService
    ): Response {
        $report = $ownerTrendService->getReport(
            request('period', 'daily_7'),
            request('date_from'),
            request('date_to'),
        );

        if (request('format') === 'xlsx') {
            $rows = [
                ['label', 'periode', 'revenue', 'margin', 'volume'],
            ];

            foreach ($report['rows'] as $row) {
                $rows[] = [
                    $row['date_label'],
                    $row['date_key'],
                    number_format((float) $row['revenue'], 2, '.', ''),
                    number_format((float) $row['margin'], 2, '.', ''),
                    $row['volume'],
                ];
            }

            return response($xlsxExportService->build('Owner Trends', $rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=owner-trend-report.xlsx',
            ]);
        }

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['label', 'periode', 'revenue', 'margin', 'volume']);

        foreach ($report['rows'] as $row) {
            fputcsv($handle, [
                $row['date_label'],
                $row['date_key'],
                number_format((float) $row['revenue'], 2, '.', ''),
                number_format((float) $row['margin'], 2, '.', ''),
                $row['volume'],
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=owner-trend-report.csv',
        ]);
    }
}
