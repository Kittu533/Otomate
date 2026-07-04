<?php

namespace App\Filament\Pages;

use App\Models\Transaction;
use App\Models\User;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class OwnerTransactionHistory extends Page
{
    protected string $view = 'filament.pages.owner-transaction-history';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static ?string $slug = 'owner-transaction-history';

    protected static ?string $title = 'Owner Transaction History';

    public ?string $date_from = null;

    public ?string $date_to = null;

    public ?string $type = null;

    public ?int $mekanik_id = null;

    public bool $show_voided = false;

    public static function canAccess(): bool
    {
        return auth()->user()?->role === 'owner';
    }

    public function mount(): void
    {
        $this->date_from = request()->query('date_from');
        $this->date_to = request()->query('date_to');
        $this->type = request()->query('type');
        $this->mekanik_id = request()->integer('mekanik_id') ?: null;
        $this->show_voided = request()->boolean('show_voided');
    }

    public function getTransactionsProperty()
    {
        return static::queryForFilters([
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'type' => $this->type,
            'mekanik_id' => $this->mekanik_id,
            'show_voided' => $this->show_voided,
        ])
            ->latest('id')
            ->get();
    }

    public function getMekaniksProperty()
    {
        return User::query()
            ->where('role', 'mekanik')
            ->orderBy('name')
            ->get();
    }

    public static function queryForFilters(array $filters): Builder
    {
        return Transaction::query()
            ->with('service.mekanik')
            ->when(! filter_var($filters['show_voided'] ?? false, FILTER_VALIDATE_BOOL), fn (Builder $query): Builder => $query->where('is_void', false))
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $dateFrom): Builder => $query->whereDate('tanggal', '>=', $dateFrom))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $dateTo): Builder => $query->whereDate('tanggal', '<=', $dateTo))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type): Builder => $query->where('tipe', $type))
            ->when($filters['mekanik_id'] ?? null, fn (Builder $query, mixed $mekanikId): Builder => $query->whereHas('service', fn (Builder $serviceQuery): Builder => $serviceQuery->where('mekanik_id', (int) $mekanikId)));
    }
}
