<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Models\Kategori;
use App\Models\Product;
use App\Services\AuditService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('kategori_id')
                    ->label('Kategori')
                    ->required()
                    ->options(Kategori::query()->orderBy('name')->pluck('name', 'id')->all()),
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->unique(
                        column: 'name',
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('kategori_id', $get('kategori_id')),
                    ),
                TextInput::make('harga')
                    ->required()
                    ->numeric()
                    ->minValue(0),
                TextInput::make('satuan')
                    ->required()
                    ->maxLength(30),
                Select::make('tipe')
                    ->required()
                    ->options([
                        'barang' => 'Barang',
                        'jasa' => 'Jasa',
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->latest('id'))
            ->columns([
                TextColumn::make('kategori.name')
                    ->label('Kategori')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('harga')
                    ->money('IDR', locale: 'id'),
                TextColumn::make('satuan'),
                TextColumn::make('tipe')
                    ->badge(),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('Ubah')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->iconPosition('before'),
                DeleteAction::make()
                    ->label('Hapus')
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->button()
                    ->iconPosition('before')
                    ->action(function (Product $record): void {
                        app(AuditService::class)->record(
                            'product.deleted',
                            $record,
                            static::auditData($record),
                            [],
                        );

                        $record->delete();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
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
    public static function auditData(Product $product): array
    {
        return [
            'kategori_id' => $product->kategori_id,
            'name' => $product->name,
            'harga' => $product->harga,
            'satuan' => $product->satuan,
            'tipe' => $product->tipe,
        ];
    }

    private static function isAdmin(): bool
    {
        return auth()->user()?->role === 'admin';
    }
}
