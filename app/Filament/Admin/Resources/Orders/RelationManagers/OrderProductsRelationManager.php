<?php

namespace App\Filament\Admin\Resources\Orders\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Models\OrderProduct;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OrderProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'order_products';

    protected static ?string $title = 'Daftar Produk';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('product_id')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product.educationSubject.name')
            ->columns([
                TextColumn::make('number')
                    ->label('No.')
                    ->rowIndex(),
                TextColumn::make('product.code')
                    ->label('Kode MMJ')
                    ->toggleable(),
                TextColumn::make('product.educationSubject.name')
                    ->label('Mapel')
                    ->searchable(),
                TextColumn::make('product.educationClass.name')
                    ->label('Kelas'),
                TextColumn::make('product.Curriculum.name')
                    ->label('Kurikulum'),
                TextColumn::make('product.Type.code')
                    ->label('Tipe')
                    ->tooltip(fn (OrderProduct $record) => $record->product->type->name),
                TextColumn::make('quantity')
                    ->label('Oplah')
                    ->numeric()
                    ->summarize([
                        Sum::make(),
                    ]),
                TextColumn::make('result')
                    ->label('Hasil')
                    ->numeric()
                    ->default(0),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pending' => 'gray',
                        'SPK Dibuat' => 'primary',
                        'Dicetak' => 'info',
                        'Dikirim' => 'success',
                        'Ditolak' => 'danger',
                    })
                    ->icon(fn (string $state): string => match ($state) {
                        'Pending' => 'heroicon-o-clock',
                        'SPK Dibuat' => 'heroicon-o-clipboard-document-check',
                        'Dicetak' => 'heroicon-o-printer',
                        'Dikirim' => 'heroicon-o-truck',
                        'Ditolak' => 'heroicon-o-ban',
                    }),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->headerActions([
                // Tables\Actions\CreateAction::make(),
            ])
            ->recordActions([
                // Tables\Actions\EditAction::make(),
                // Tables\Actions\DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
