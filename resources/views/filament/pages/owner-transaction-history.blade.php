<x-filament-panels::page>
    <div class="owner-shell">
        <form method="GET" class="owner-toolbar md:grid-cols-5">
            <input type="date" name="date_from" value="{{ $this->date_from }}" class="owner-field">
            <input type="date" name="date_to" value="{{ $this->date_to }}" class="owner-field">
            <select name="type" class="owner-field">
            <option value="">Semua Tipe</option>
            <option value="pemasukan" @selected($this->type === 'pemasukan')>Pemasukan</option>
            <option value="pengeluaran" @selected($this->type === 'pengeluaran')>Pengeluaran</option>
            </select>
            <select name="mekanik_id" class="owner-field">
                <option value="">Semua Mekanik</option>
                @foreach ($this->mekaniks as $mekanik)
                    <option value="{{ $mekanik->id }}" @selected($this->mekanik_id === $mekanik->id)>{{ $mekanik->name }}</option>
                @endforeach
            </select>
            <label class="owner-field-label">
                <input type="checkbox" name="show_voided" value="1" @checked($this->show_voided) class="rounded border-stone-300 text-amber-500 focus:ring-amber-400">
                <span>Tampilkan transaksi dibatalkan</span>
            </label>
            <button type="submit" class="owner-button-primary">Terapkan</button>
            <a
                href="{{ route('owner.transactions.export', request()->query()) }}"
                class="owner-button-secondary text-center"
            >
                Unduh CSV
            </a>
            <a
                href="{{ route('owner.transactions.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
                class="owner-button-secondary text-center"
            >
                Unduh XLSX
            </a>
        </form>

        <div class="space-y-3">
            @foreach ($this->transactions as $transaction)
                <article class="owner-card">
                    <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                        <div class="space-y-1">
                            <p class="text-base font-semibold text-stone-950 dark:text-white">{{ $transaction->keterangan }}</p>
                            <p class="owner-copy">{{ \App\Support\UiLabel::transactionType($transaction->tipe) }} • {{ \App\Support\Rupiah::format($transaction->nominal) }}</p>
                            @if ($transaction->service?->mekanik)
                                <p class="owner-copy">{{ $transaction->service->mekanik->name }}</p>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <span class="owner-pill">{{ $transaction->tanggal?->format('d M Y') ?? $transaction->tanggal }}</span>
                            @if ($transaction->is_void)
                                <span class="owner-pill border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-200">Dibatalkan</span>
                            @endif
                        </div>
                    </div>
                    @if ($transaction->is_void)
                        <p class="mt-3 text-sm text-rose-700 dark:text-rose-200">Alasan pembatalan: {{ $transaction->void_reason }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
