<?php

namespace App\Filament\Admin\Resources\MaterialPurchases;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Fieldset;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Components\RichEditor;
use App\Models\MaterialPurchaseItem;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Admin\Resources\MaterialPurchases\RelationManagers\ItemsRelationManager;
use App\Filament\Admin\Resources\MaterialPurchases\Pages\ListMaterialPurchases;
use App\Filament\Admin\Resources\MaterialPurchases\Pages\CreateMaterialPurchase;
use App\Filament\Admin\Resources\MaterialPurchases\Pages\ViewMaterialPurchase;
use App\Filament\Admin\Resources\MaterialPurchases\Pages\EditMaterialPurchase;
use App\Models\MaterialPurchase;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MaterialPurchaseResource extends Resource
{
    protected static ?string $model = MaterialPurchase::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-banknotes';

    protected static string | \UnitEnum | null $navigationGroup = 'Master Bahan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Pembelian Bahan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('purhase_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Informasi Pembelian')
                            ->schema([
                                // Writable fields
                                Fieldset::make()
                                    ->columnSpanFull()
                                    ->label('Data Pembelian')
                                    ->hiddenOn('view')
                                    ->schema([
                                        Select::make('material_supplier_id')
                                            ->label('Supplier')
                                            ->relationship('materialSupplier', 'name')
                                            ->required(),
                                        TextInput::make('proof_number')
                                            ->label('Nomor Faktur')
                                            ->required()
                                            ->maxLength(255),
                                        DatePicker::make('purchase_date')
                                            ->label('Tanggal Pembelian')
                                            ->required(),
                                        DatePicker::make('paid_off_date')
                                            ->label('Tanggal Pelunasan'),
                                        ToggleButtons::make('is_paid')
                                            ->label('Lunas?')
                                            ->inline()
                                            ->options([
                                                0 => 'Belum',
                                                1 => 'Sudah',
                                            ])
                                            ->required()
                                            ->live()
                                            ->hiddenOn('view'),
                                    ]),

                                // Read-only fields
                                Fieldset::make()
                                    ->columnSpanFull()
                                    ->label('Data Pembelian')
                                    ->schema([
                                        TextEntry::make('material_supplier_view')
                                            ->label('Supplier')
                                            ->state(fn (?MaterialPurchase $record) => $record?->materialSupplier?->name),
                                        TextEntry::make('proof_number_view')
                                            ->label('Nomor Faktur')
                                            ->state(fn (?MaterialPurchase $record) => $record?->proof_number),
                                        TextEntry::make('purchase_date_view')
                                            ->label('Tanggal Pembelian')
                                            ->state(fn (?MaterialPurchase $record) => $record?->purchase_date),
                                        TextEntry::make('paid_off_date_view')
                                            ->label('Tanggal Pelunasan')
                                            ->state(fn (?MaterialPurchase $record) => $record->paid_off_date ?? '-'),
                                    ])
                                    ->visibleOn('view'),
                                Fieldset::make()
                                    ->columnSpanFull()
                                    ->label('Catatan Pelunasan')
                                    ->schema([
                                        TextEntry::make('notes_ph')
                                            ->hiddenLabel()
                                            ->hidden(fn ($get) => $get('is_paid'))
                                            ->hiddenOn('view')
                                            ->state(function (?MaterialPurchase $record) {
                                                if (! $record?->is_paid) {
                                                    return 'Catatan pelunasan akan muncul setelah Anda memilih "Sudah" pada pilihan "Lunas?" di atas.';
                                                }

                                                return new HtmlString($record->notes ?? '-');
                                            })
                                            ->columnSpanFull(),
                                        TextEntry::make('paid_notes')
                                            ->hiddenLabel()
                                            ->visibleOn('view')
                                            ->state(function (?MaterialPurchase $record) {
                                                return new HtmlString($record->notes ?? '-');
                                            })
                                            ->columnSpanFull(),
                                        RichEditor::make('notes')
                                            ->hidden(fn ($get) => ! $get('is_paid'))
                                            ->hiddenOn('view')
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Item Pembelian')
                            ->hiddenOn('view')
                            ->schema([
                                Repeater::make('items')
                                    ->relationship('items')
                                    ->columns([
                                        'lg' => 4,
                                    ])
                                    ->schema([
                                        Select::make('material_id')
                                            ->label('Bahan')
                                            ->relationship('material', 'name')
                                            ->live()
                                            ->afterStateUpdated(function ($state, $set) {
                                                $material = $state;
                                                $latestMaterialPurchase = MaterialPurchaseItem::latest()
                                                    ->whereHas('materialPurchase', function (Builder $query) use ($material) {
                                                        $query->where('material_id', $material);
                                                    })
                                                    ->first();
                                                $set('price', $latestMaterialPurchase ? $latestMaterialPurchase->price : 0);
                                            })
                                            ->required(),
                                        TextInput::make('quantity')
                                            ->label('Jumlah')
                                            ->required()
                                            ->numeric()
                                            ->live(),
                                        TextInput::make('price')
                                            ->label('Harga Satuan')
                                            ->required()
                                            ->numeric()
                                            ->live(),
                                        TextEntry::make('total')
                                            ->label('Total')
                                            ->state(function (Get $get) {
                                                $quantity = intval($get('quantity')) ?? 0;
                                                $price = intval($get('price')) ?? 0;
                                                $total = $quantity * $price;

                                                return new HtmlString('<span class="text-right">Rp. '.formatNumber($total).'</span>');
                                            }),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('materialSupplier.name')
                    ->label('Supplier')
                    ->sortable(),
                TextColumn::make('proof_number')
                    ->label('Nomor Faktur')
                    ->searchable(),
                TextColumn::make('purchase_date')
                    ->label('Tanggal Pembelian')
                    ->date()
                    ->sortable(),
                IconColumn::make('is_paid')
                    ->label('Lunas?')
                    ->boolean(),
                TextColumn::make('paid_off_date')
                    ->label('Tanggal Pelunasan')
                    ->date()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterialPurchases::route('/'),
            'create' => CreateMaterialPurchase::route('/create'),
            'view' => ViewMaterialPurchase::route('/{record}'),
            'edit' => EditMaterialPurchase::route('/{record}/edit'),
        ];
    }
}
