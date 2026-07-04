<?php

namespace App\Http\Controllers\Owner;

use App\Filament\Pages\OwnerTransactionHistory;
use App\Http\Controllers\Controller;
use App\Services\SimpleXlsxExportService;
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
                ['tanggal', 'tipe', 'nominal', 'keterangan', 'mekanik', 'is_void', 'void_reason'],
            ];

            foreach ($transactions as $transaction) {
                $rows[] = [
                    $transaction->tanggal?->toDateString() ?? '',
                    $transaction->tipe,
                    number_format((float) $transaction->nominal, 2, '.', ''),
                    $transaction->keterangan,
                    $transaction->service?->mekanik?->name ?? '',
                    $transaction->is_void ? '1' : '0',
                    $transaction->void_reason ?? '',
                ];
            }

            return response($xlsxExportService->build('Transactions', $rows), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename=owner-transaction-history.xlsx',
            ]);
        }

        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, ['tanggal', 'tipe', 'nominal', 'keterangan', 'mekanik', 'is_void', 'void_reason']);

        foreach ($transactions as $transaction) {
            fputcsv($handle, [
                $transaction->tanggal?->toDateString(),
                $transaction->tipe,
                number_format((float) $transaction->nominal, 2, '.', ''),
                $transaction->keterangan,
                $transaction->service?->mekanik?->name,
                $transaction->is_void ? '1' : '0',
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
