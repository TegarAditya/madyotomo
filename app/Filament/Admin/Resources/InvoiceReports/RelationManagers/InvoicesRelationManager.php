<?php

namespace App\Filament\Admin\Resources\InvoiceReports\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use App\Models\Invoice;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Invoice terkait';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('document_number')
                    ->label('No. Invoice')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('document_number')
            ->columns([
                TextColumn::make('document_number')
                    ->label('No. Invoice'),
                TextColumn::make('price')
                    ->label('Harga/Druk')
                    ->money('IDR', locale: 'id-ID')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Jumlah')
                    ->numeric(decimalSeparator: ',', thousandsSeparator: '.')
                    ->default(fn (Invoice $record) => $record->order->order_products->sum('quantity')),
                TextColumn::make('total_price')
                    ->label('Total Harga')
                    ->money('IDR', locale: 'id-ID')
                    ->default(fn (Invoice $record) => $record->price * $record->order->order_products->sum('quantity')),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                //
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }
}
