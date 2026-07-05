<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\OwnerMekanikPerformanceService;
use App\Services\SimpleXlsxExportService;
use App\Support\Rupiah;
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

        $summaryRows = $this->summaryRows($report);
        $detailRows = $this->detailRows($report);

        if (request('format') === 'xlsx') {
            return response($xlsxExportService->buildWorkbook([
                [
                    'name' => 'Ringkasan',
                    'rows' => $summaryRows,
                ],
                [
                    'name' => 'Detail Performa',
                    'rows' => $detailRows,
                ],
            ]), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=owner-mekanik-performance.xlsx',
            ]);
        }

        $handle = fopen('php://temp', 'r+');

        foreach ($summaryRows as $row) {
            fputcsv($handle, $row);
        }

        fputcsv($handle, []);

        foreach ($detailRows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=owner-mekanik-performance.csv',
        ]);
    }

    private function summaryRows(array $report): array
    {
        $mekaniks = collect($report['mekaniks']);
        $totalRevenue = $mekaniks->sum('revenue');
        $totalServices = $mekaniks->sum('service_count');
        $completedServices = $mekaniks->sum('completed_count');
        $averageTicket = $totalServices > 0 ? $totalRevenue / $totalServices : 0;
        $topMekanik = $mekaniks->sortByDesc('revenue')->first()['name'] ?? 'Belum ada mekanik';

        return [
            ['Laporan Performa Mekanik'],
            [],
            ['Label', 'Nilai'],
            ['Rentang Data', (request('date_from') ?: 'awal') . ' s/d ' . (request('date_to') ?: 'akhir')],
            ['Pendapatan', Rupiah::format($totalRevenue)],
            ['Total Servis', number_format((int) $totalServices) . ' servis'],
            ['Servis Selesai', number_format((int) $completedServices) . ' servis'],
            ['Rata-rata Tiket', Rupiah::format($averageTicket)],
            ['Top Mekanik', $topMekanik],
        ];
    }

    private function detailRows(array $report): array
    {
        $rows = [
            ['Mekanik', 'Total Servis', 'Servis Selesai', 'Pendapatan', 'Rata-rata Tiket'],
        ];

        foreach ($report['mekaniks'] as $mekanik) {
            $rows[] = [
                $mekanik['name'],
                number_format((int) $mekanik['service_count']) . ' servis',
                number_format((int) $mekanik['completed_count']) . ' servis',
                Rupiah::format($mekanik['revenue']),
                Rupiah::format($mekanik['average_ticket']),
            ];
        }

        return $rows;
    }
}
