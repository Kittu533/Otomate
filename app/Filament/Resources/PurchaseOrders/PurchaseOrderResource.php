<?php

namespace App\Filament\Resources\PurchaseOrders;

use App\Filament\Resources\PurchaseOrders\Pages\CreatePurchaseOrder;
use App\Filament\Resources\PurchaseOrders\Pages\ListPurchaseOrders;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\PurchaseOrderService;
use App\Services\StokService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PurchaseOrderResource extends Resource
{
    protected static ?string $model = PurchaseOrder::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('supplier_id')
                    ->label('Pemasok')
                    ->required()
                    ->options(Supplier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                    ->rules([Rule::exists('suppliers', 'id')]),
                DatePicker::make('tanggal')
                    ->required()
                    ->default(today()),
                Select::make('status')
                    ->required()
                    ->options([
                        'draft' => 'Draf',
                        'ordered' => 'Dipesan',
                    ])
                    ->default('draft'),
                Textarea::make('notes')
                    ->rows(3),
                Repeater::make('items')
                    ->label('Detail Barang')
                    ->required()
                    ->defaultItems(1)
                    ->minItems(1)
                    ->schema([
                        Select::make('product_id')
                            ->label('Barang')
                            ->required()
                            ->options(Product::query()->where('tipe', 'barang')->orderBy('name')->pluck('name', 'id')->all())
                            ->rules([
                                Rule::exists('products', 'id')->where('tipe', 'barang'),
                            ]),
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->required()
                            ->integer()
                            ->minValue(1),
                        TextInput::make('harga_beli')
                            ->required()
                            ->numeric()
                            ->minValue(0),
                    ])
                    ->columns(3),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('supplier')->latest('id'))
            ->columns([
                TextColumn::make('tanggal')
                    ->date(),
                TextColumn::make('supplier.name')
                    ->label('Pemasok')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'draft' => 'Draf',
                        'ordered' => 'Dipesan',
                        default => $state ?? '-',
                    }),
                TextColumn::make('items_count')
                    ->counts('items')
                    ->label('Item'),
            ])
            ->recordActions([
                Action::make('receive')
                    ->label('Terima Barang')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, ['draft', 'ordered'], true))
                    ->action(function (PurchaseOrder $record): void {
                        $before = static::auditData($record);

                        $purchaseOrder = app(PurchaseOrderService::class)->receive(
                            $record,
                            app(StokService::class),
                        );

                        app(AuditService::class)->record(
                            'purchase_order.received',
                            $purchaseOrder,
                            $before,
                            static::auditData($purchaseOrder),
                        );
                    }),
                Action::make('cancel')
                    ->label('Batalkan')
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before')
                    ->visible(fn (PurchaseOrder $record): bool => in_array($record->status, ['draft', 'ordered'], true))
                    ->action(function (PurchaseOrder $record): void {
                        $before = static::auditData($record);

                        $purchaseOrder = app(PurchaseOrderService::class)->cancel($record);

                        app(AuditService::class)->record(
                            'purchase_order.cancelled',
                            $purchaseOrder,
                            $before,
                            static::auditData($purchaseOrder),
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseOrders::route('/'),
            'create' => CreatePurchaseOrder::route('/create'),
        ];
    }

    public static function canViewAny(): bool
    {
        return static::isAdmin();
    }

    public static function canCreate(): bool
    {
        return static::isAdmin();
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public static function auditData(PurchaseOrder $purchaseOrder): array
    {
        $purchaseOrder->loadMissing('items');

        return [
            'supplier_id' => $purchaseOrder->supplier_id,
            'tanggal' => $purchaseOrder->tanggal?->toDateString(),
            'status' => $purchaseOrder->status,
            'notes' => $purchaseOrder->notes,
            'items' => $purchaseOrder->items->map(fn ($item): array => [
                'product_id' => $item->product_id,
                'qty' => $item->qty,
                'harga_beli' => number_format((float) $item->harga_beli, 2, '.', ''),
            ])->all(),
        ];
    }

    private static function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }
}
