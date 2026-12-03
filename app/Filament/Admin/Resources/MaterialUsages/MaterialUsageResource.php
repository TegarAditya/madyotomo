<?php

namespace App\Filament\Admin\Resources\MaterialUsages;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Fieldset;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use App\Models\Material;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Admin\Resources\MaterialUsages\Pages\ListMaterialUsages;
use App\Filament\Admin\Resources\MaterialUsages\Pages\CreateMaterialUsage;
use App\Filament\Admin\Resources\MaterialUsages\Pages\ViewMaterialUsage;
use App\Filament\Admin\Resources\MaterialUsages\Pages\EditMaterialUsage;
use App\Models\MaterialUsage;
use Filament\Forms;
use Filament\Forms\Components\Repeater;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MaterialUsageResource extends Resource
{
    protected static ?string $model = MaterialUsage::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string | \UnitEnum | null $navigationGroup = 'Master Bahan';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Pemakaian Bahan';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Fieldset::make()
                    ->columnSpanFull()
                    ->label('Data Pemakaian')
                    ->schema([
                        DatePicker::make('usage_date')
                            ->label('Tanggal Pemakaian')
                            ->columnSpanFull()
                            ->required(),
                        Textarea::make('notes')
                            ->hidden()
                            ->columnSpanFull(),
                    ]),
                Fieldset::make()
                    ->columnSpanFull()
                    ->label('Bahan yang Digunakan')
                    ->columns(1)
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->hiddenLabel()
                            ->columns(3)
                            ->schema([
                                Select::make('material_id')
                                    ->label('Bahan')
                                    ->relationship('material', 'name')
                                    ->live()
                                    ->required(),
                                TextInput::make('quantity')
                                    ->label('Jumlah')
                                    ->suffix(function ($get) {
                                        $unit = Material::find($get('material_id'));
                                        if (! $unit) {
                                            return '';
                                        }

                                        return $unit->unit;
                                    })
                                    ->numeric()
                                    ->required(),
                                Select::make('machine_id')
                                    ->label('Untuk Mesin')
                                    ->relationship('machine', 'name')
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('usage_date')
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMaterialUsages::route('/'),
            'create' => CreateMaterialUsage::route('/create'),
            'view' => ViewMaterialUsage::route('/{record}'),
            'edit' => EditMaterialUsage::route('/{record}/edit'),
        ];
    }
}
