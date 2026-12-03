<?php

namespace App\Filament\Admin\Resources\Orders\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use DateTime;
use App\Models\Invoice;
use App\Models\OrderProduct;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\RawJs;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoicesRelationManager extends RelationManager
{
    protected static string $relationship = 'invoices';

    protected static ?string $title = 'Invoice';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('document_number_ph')
                    ->label('Nomor Invoice')
                    ->content(function (callable $set, $get) {
                        $document_number = $this->getInvoiceNumber($get('entry_date'));

                        $set('document_number', $document_number);

                        return $document_number;
                    }),
                Hidden::make('document_number'),
                TextInput::make('price')
                    ->label('Harga/Druk')
                    ->required()
                    ->mask(RawJs::make('$money($input)'))
                    ->prefix('Rp')
                    ->stripCharacters(',')
                    ->numeric(),
                DatePicker::make('entry_date')
                    ->required()
                    ->default(now()->format('Y-m-d')),
                DatePicker::make('due_date')
                    ->required()
                    ->default(now()->addDays(7)->format('Y-m-d')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('document_number')
            ->columns([
                TextColumn::make('document_number'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('pdf')
                    ->label('Download')
                    ->color('success')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->authorize(true)
                    ->action(fn (Invoice $record) => $this->downloadInvoice($record)),
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public function isReadOnly(): bool
    {
        if (Auth::user()->can('Create:Order')) {
            return false;
        }

        return true;
    }

    protected function getInvoiceNumber(string $entryDate): string
    {
        $document_number = $this->getOwnerRecord()->document_number;
        $used_number = strstr($document_number, '/', true);
        $customer = $this->getOwnerRecord()->customer->code;
        $month = (new DateTime('@'.strtotime($entryDate)))->format('m');
        $year = (new DateTime('@'.strtotime($entryDate)))->format('Y');
        $romanNumerals = [
            '01' => 'I',
            '02' => 'II',
            '03' => 'III',
            '04' => 'IV',
            '05' => 'V',
            '06' => 'VI',
            '07' => 'VII',
            '08' => 'VIII',
            '09' => 'IX',
            '10' => 'X',
            '11' => 'XI',
            '12' => 'XII',
        ];
        $romanMonth = $romanNumerals[$month];

        $document_number = "{$used_number}/MT/FT/{$customer}/{$romanMonth}/{$year}";

        return $document_number;
    }

    protected function getProductQuantity(int $orderProductId): int
    {
        return OrderProduct::query()
            ->where('id', $orderProductId)
            ->value('quantity');
    }

    protected function downloadInvoice(Invoice $record): StreamedResponse
    {
        return response()->streamDownload(function () use ($record) {
            $invoiceItems = $record->order->orderProducts->map(function ($orderProduct) use ($record) {
                $productName = $orderProduct->product->educationSubject->name.' - '.$orderProduct->product->educationClass->name;
                $productQuantity = $orderProduct->quantity;
                $productPrice = $record->price * $productQuantity;

                return [
                    'product' => $productName,
                    'quantity' => number_format($productQuantity, 0, ',', '.'),
                    'price' => number_format($productPrice, 2, ',', '.'),
                ];
            });

            $totalQuantity = number_format($record->order->orderProducts->sum('quantity'), 0, ',', '.');
            $totalPrice = number_format($record->price * $record->order->orderProducts->sum('quantity'), 2, ',', '.');

            $total = [
                'quantity' => $totalQuantity,
                'price' => $totalPrice,
            ];

            $index = 1;

            $paperConfig = $record->order->spks->first()->configuration;

            echo Pdf::loadView('pdf.invoice', ['record' => $record, 'invoiceItems' => $invoiceItems, 'total' => $total, 'index' => $index, 'config' => $paperConfig])
                ->setOption(['defaultFont' => 'sans-serif'])
                ->setPaper('a4', 'portrait')
                ->stream();
        }, str_replace('/', '_', $record->document_number).'.pdf');
    }
}
