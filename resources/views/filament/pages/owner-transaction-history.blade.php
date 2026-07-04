<x-filament-panels::page>
    <form method="GET" class="grid gap-4 rounded-lg border border-stone-200 bg-white p-4 md:grid-cols-5">
        <input type="date" name="date_from" value="{{ $this->date_from }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm">
        <input type="date" name="date_to" value="{{ $this->date_to }}" class="rounded-md border border-stone-300 px-3 py-2 text-sm">
        <select name="type" class="rounded-md border border-stone-300 px-3 py-2 text-sm">
            <option value="">Semua Tipe</option>
            <option value="pemasukan" @selected($this->type === 'pemasukan')>Pemasukan</option>
            <option value="pengeluaran" @selected($this->type === 'pengeluaran')>Pengeluaran</option>
        </select>
        <select name="mekanik_id" class="rounded-md border border-stone-300 px-3 py-2 text-sm">
            <option value="">Semua Mekanik</option>
            @foreach ($this->mekaniks as $mekanik)
                <option value="{{ $mekanik->id }}" @selected($this->mekanik_id === $mekanik->id)>{{ $mekanik->name }}</option>
            @endforeach
        </select>
        <label class="flex items-center gap-2 rounded-md border border-stone-300 px-3 py-2 text-sm">
            <input type="checkbox" name="show_voided" value="1" @checked($this->show_voided)>
            Tampilkan voided
        </label>
        <button type="submit" class="rounded-md bg-amber-500 px-4 py-2 text-sm font-semibold text-stone-950">Filter</button>
        <a
            href="{{ route('owner.transactions.export', request()->query()) }}"
            class="rounded-md border border-stone-300 px-4 py-2 text-center text-sm font-semibold text-stone-700"
        >
            Export CSV
        </a>
        <a
            href="{{ route('owner.transactions.export', array_merge(request()->query(), ['format' => 'xlsx'])) }}"
            class="rounded-md border border-stone-300 px-4 py-2 text-center text-sm font-semibold text-stone-700"
        >
            Export XLSX
        </a>
    </form>

    <div class="space-y-3">
        @foreach ($this->transactions as $transaction)
            <article class="rounded-lg border border-stone-200 bg-white p-4">
                <p class="font-semibold text-stone-900">{{ $transaction->keterangan }}</p>
                <p class="text-sm text-stone-600">{{ $transaction->tipe }} • {{ number_format((float) $transaction->nominal, 0, ',', '.') }}</p>
                @if ($transaction->service?->mekanik)
                    <p class="text-sm text-stone-600">{{ $transaction->service->mekanik->name }}</p>
                @endif
                @if ($transaction->is_void)
                    <p class="text-sm text-rose-700">Voided: {{ $transaction->void_reason }}</p>
                @endif
            </article>
        @endforeach
    </div>
</x-filament-panels::page>
