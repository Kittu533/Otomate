<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\OwnerMekanikPerformanceService;
use App\Services\SimpleXlsxExportService;
use Illuminate\Http\Response;

class MekanikPerformanceExportController extends Controller
{
    public function __invoke(
        OwnerMekanikPerformanceService $ownerMekanikPerformanceService,
        SimpleXlsxExportService $xlsxExportService
    ): Response {
        $report = $ownerMekanikPerformanceService->getReport(
            request('date_from'),
            request('date_to'),
        );

        if (request('format') === 'xlsx') {
            $rows = [
                ['mekanik', 'service_count', 'completed_count', 'revenue', 'average_ticket'],
            ];

            foreach ($report['mekaniks'] as $mekanik) {
                $rows[] = [
                    $mekanik['name'],
                    $mekanik['service_count'],
                    $mekanik['completed_count'],
                    number_format((float) $mekanik['revenue'], 2, '.', ''),
                    number_format((float) $mekanik['average_ticket'], 2, '.', ''),
                ];
            }

            return response($xlsxExportService->build('Mekanik Performance', $rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=owner-mekanik-performance.xlsx',
            ]);
        }

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['mekanik', 'service_count', 'completed_count', 'revenue', 'average_ticket']);

        foreach ($report['mekaniks'] as $mekanik) {
            fputcsv($handle, [
                $mekanik['name'],
                $mekanik['service_count'],
                $mekanik['completed_count'],
                number_format((float) $mekanik['revenue'], 2, '.', ''),
                number_format((float) $mekanik['average_ticket'], 2, '.', ''),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=owner-mekanik-performance.csv',
        ]);
    }
}
