<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\OwnerTrendService;
use App\Services\SimpleXlsxExportService;
use App\Support\Rupiah;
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

        $summaryRows = $this->summaryRows($report);
        $detailRows = $this->detailRows($report);

        if (request('format') === 'xlsx') {
            return response($xlsxExportService->buildWorkbook([
                [
                    'name' => 'Ringkasan',
                    'rows' => $summaryRows,
                ],
                [
                    'name' => 'Detail Tren',
                    'rows' => $detailRows,
                ],
            ]), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=owner-trend-report.xlsx',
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
            'Content-Disposition' => 'attachment; filename=owner-trend-report.csv',
        ]);
    }

    private function summaryRows(array $report): array
    {
        $rows = $report['rows'];
        $revenue = collect($rows)->sum('revenue');
        $margin = collect($rows)->sum('margin');
        $volume = collect($rows)->sum('volume');
        $transactionCount = collect($rows)->sum('transaction_count');
        $averageTicket = $transactionCount > 0 ? $revenue / $transactionCount : 0;
        $startDate = collect($rows)->pluck('start_date')->filter()->first() ?? '-';
        $endDate = collect($rows)->pluck('end_date')->filter()->last() ?? '-';

        return [
            ['Laporan Tren Owner'],
            [],
            ['Label', 'Nilai'],
            ['Periode', $report['heading']],
            ['Rentang Data', $startDate . ' s/d ' . $endDate],
            ['Pendapatan', Rupiah::format($revenue)],
            ['Margin', Rupiah::format($margin)],
            ['Volume Servis', number_format((int) $volume) . ' servis'],
            ['Jumlah Transaksi', number_format((int) $transactionCount) . ' transaksi'],
            ['Rata-rata Tiket', Rupiah::format($averageTicket)],
        ];
    }

    private function detailRows(array $report): array
    {
        $rows = [
            ['Label', 'Periode', 'Pendapatan', 'Margin', 'Volume Servis', 'Jumlah Transaksi', 'Rata-rata Tiket', 'Top Mekanik', 'Top Layanan'],
        ];

        foreach ($report['rows'] as $row) {
            $rows[] = [
                $row['date_label'],
                $row['start_date'] . ' s/d ' . $row['end_date'],
                Rupiah::format($row['revenue']),
                Rupiah::format($row['margin']),
                number_format((int) $row['volume']) . ' servis',
                number_format((int) $row['transaction_count']) . ' transaksi',
                Rupiah::format($row['average_ticket']),
                $row['top_mekanik_label'],
                $row['top_service_label'],
            ];
        }

        return $rows;
    }
}
