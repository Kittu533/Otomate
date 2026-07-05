<?php

namespace App\Http\Controllers\Owner;

use App\Filament\Pages\OwnerTransactionHistory;
use App\Http\Controllers\Controller;
use App\Services\SimpleXlsxExportService;
use App\Support\Rupiah;
use App\Support\UiLabel;
use Illuminate\Http\Response;

class TransactionExportController extends Controller
{
    public function __invoke(SimpleXlsxExportService $xlsxExportService): Response
    {
        $transactions = OwnerTransactionHistory::queryForFilters(request()->only([
            'date_from',
            'date_to',
            'type',
            'mekanik_id',
            'show_voided',
        ]))
            ->latest('id')
            ->get();

        if (request('format') === 'xlsx') {
            $rows = [
                ['Tanggal', 'Tipe', 'Nominal (Rp)', 'Keterangan', 'Mekanik', 'Dibatalkan', 'Alasan Pembatalan'],
            ];

            foreach ($transactions as $transaction) {
                $rows[] = [
                    $transaction->tanggal?->toDateString() ?? '',
                    UiLabel::transactionType($transaction->tipe),
                    Rupiah::format($transaction->nominal),
                    $transaction->keterangan,
                    $transaction->service?->mekanik?->name ?? '',
                    $transaction->is_void ? 'Ya' : 'Tidak',
                    $transaction->void_reason ?? '',
                ];
            }

            return response($xlsxExportService->build('Riwayat Transaksi', $rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=owner-transaction-history.xlsx',
            ]);
        }

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['Tanggal', 'Tipe', 'Nominal (Rp)', 'Keterangan', 'Mekanik', 'Dibatalkan', 'Alasan Pembatalan']);

        foreach ($transactions as $transaction) {
            fputcsv($handle, [
                $transaction->tanggal?->toDateString(),
                UiLabel::transactionType($transaction->tipe),
                Rupiah::format($transaction->nominal),
                $transaction->keterangan,
                $transaction->service?->mekanik?->name,
                $transaction->is_void ? 'Ya' : 'Tidak',
                $transaction->void_reason,
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename=owner-transaction-history.csv',
        ]);
    }
}
