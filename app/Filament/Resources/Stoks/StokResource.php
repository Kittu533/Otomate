<?php

namespace App\Filament\Resources\Stoks;

use App\Filament\Resources\Stoks\Pages\CreateStok;
use App\Filament\Resources\Stoks\Pages\EditStok;
use App\Filament\Resources\Stoks\Pages\ListStoks;
use App\Models\Product;
use App\Models\Stok;
use App\Services\AuditService;
use App\Services\StokService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class StokResource extends Resource
{
    protected static ?string $model = Stok::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArchiveBox;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('product_id')
                    ->label('Barang')
                    ->required()
                    ->options(Product::query()->where('tipe', 'barang')->orderBy('name')->pluck('name', 'id')->all())
                    ->rules([
                        Rule::exists('products', 'id')->where('tipe', 'barang'),
                    ])
                    ->unique(ignoreRecord: true),
                TextInput::make('jumlah')
                    ->required()
                    ->integer()
                    ->minValue(0),
                TextInput::make('satuan')
                    ->required()
                    ->maxLength(30),
                TextInput::make('minimum_threshold')
                    ->required()
                    ->integer()
                    ->minValue(0),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'))
            ->columns([
                TextColumn::make('product.name')
                    ->label('Barang')
                    ->searchable(),
                TextColumn::make('jumlah')
                    ->numeric(),
                TextColumn::make('satuan'),
                TextColumn::make('minimum_threshold')
                    ->numeric(),
            ])
            ->filters([
                Filter::make('stok_kritis')
                    ->label('Stok kritis')
                    ->query(fn ($query) => $query->critical()),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->iconPosition('before'),
                Action::make('adjust')
                    ->label('Sesuaikan Stok')
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->button()
                    ->iconPosition('before')
                    ->schema([
                        TextInput::make('qty')
                            ->label('Jumlah')
                            ->required()
                            ->integer()
                            ->minValue(1)
                            ->maxValue(fn (Get $get, Stok $record): ?int => $get('direction') === 'out' ? $record->jumlah : null),
                        Select::make('direction')
                            ->required()
                            ->options([
                                'in' => 'Masuk',
                                'out' => 'Keluar',
                            ]),
                        TextInput::make('reason')
                            ->required()
                            ->maxLength(255),
                    ])
                    ->action(function (Stok $record, array $data): void {
                        $before = static::auditData($record);
                        $stok = app(StokService::class)->adjust(
                            $record,
                            (int) $data['qty'],
                            $data['direction'],
                            $data['reason'],
                        );

                        app(AuditService::class)->record(
                            'stok.adjusted',
                            $stok,
                            $before,
                            static::auditData($stok),
                        );
                    }),
                DeleteAction::make()
                    ->label('Hapus')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStoks::route('/'),
            'create' => CreateStok::route('/create'),
            'edit' => EditStok::route('/{record}/edit'),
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
        return static::isAdmin();
    }

    public static function canDelete(Model $record): bool
    {
        return static::isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public static function auditData(Stok $stok): array
    {
        return [
            'product_id' => $stok->product_id,
            'jumlah' => $stok->jumlah,
            'satuan' => $stok->satuan,
            'minimum_threshold' => $stok->minimum_threshold,
        ];
    }

    private static function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }
}
