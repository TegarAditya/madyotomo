<?php

namespace App\Filament\Admin\Resources\Invoices;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\BulkAction;
use ZipArchive;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Admin\Resources\Invoices\Pages\ManageInvoices;
use App\Filament\Admin\Resources\Orders\OrderResource;
use App\Models\Invoice;
use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-printer';

    protected static string | \UnitEnum | null $navigationGroup = 'Master Order';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Invoice';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('order_id')
                    ->label('SPK Order')
                    ->options(fn () => Order::query()->get()->pluck('proof_number', 'id')->toArray())
                    ->disableOptionWhen(fn (string $value) => Order::find($value)->hasInvoice())
                    ->searchable(['name', 'proof_number', 'document_number'])
                    ->columnSpanFull()
                    ->required(),
                TextInput::make('document_number')
                    ->label('Nomor Invoice')
                    ->hiddenOn(['create'])
                    ->columnSpanFull(),
                Hidden::make('document_number')
                    ->hiddenOn(['update']),
                DatePicker::make('entry_date')
                    ->label('Tanggal Input')
                    ->default(Carbon::now()->format('Y-m-d'))
                    ->required(),
                DatePicker::make('due_date')
                    ->label('Tanggal Jatuh Tempo')
                    ->default(now()->addDays(7)->format('Y-m-d'))
                    ->hiddenOn(['create'])
                    ->required(),
                TextInput::make('price')
                    ->label('Harga')
                    ->required()
                    ->suffix('/druk')
                    ->numeric()
                    ->prefix('Rp'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.proof_number')
                    ->label('SPK Order')
                    ->tooltip(fn (Invoice $invoice) => $invoice->order->name)
                    ->sortable(),
                TextColumn::make('document_number')
                    ->label('Nomor Invoice')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('entry_date')
                    ->label('Tanggal Masuk')
                    ->date()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')
                    ->label('Harga/Druk')
                    ->money('IDR', locale: 'id-ID')
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Jumlah')
                    ->numeric(decimalSeparator: ',', thousandsSeparator: '.')
                    ->default(fn (Invoice $record) => $record->order->order_products->sum('quantity'))
                    ->sortable(),
                TextColumn::make('total_price')
                    ->label('Total Harga')
                    ->money('IDR', locale: 'id-ID')
                    ->default(fn (Invoice $record) => $record->price * $record->order->order_products->sum('quantity'))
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
                Action::make('pdf')
                    ->label('Download')
                    ->color('success')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->authorize(true)
                    ->action(fn (Invoice $record) => (new static)->downloadInvoice($record)),
                Action::make('open')
                    ->label('Open Order')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Invoice $record): string => OrderResource::getUrl('edit', ['record' => $record->order->id]).'?relation=3'),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('download')
                        ->label('Download')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->color('success')
                        ->action(function (Collection $records) {
                            $zip = new ZipArchive;
                            $zipFileName = 'invoices.zip';
                            $zipPath = storage_path($zipFileName);

                            if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
                                $records->each(function (Invoice $record) use ($zip) {
                                    // Generate PDF content
                                    $pdfContent = (new static)->generatePdfContent($record);
                                    // Add PDF to ZIP
                                    $zip->addFromString(str_replace('/', '_', $record->document_number).'.pdf', $pdfContent);
                                });

                                $zip->close();

                                return response()->download($zipPath)->deleteFileAfterSend(true);
                            }
                        }),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageInvoices::route('/'),
        ];
    }

    protected function downloadInvoice(Invoice $record): StreamedResponse
    {
        error_log($record->document_number);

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

    protected function generatePdfContent(Invoice $record): string
    {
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

        return Pdf::loadView('pdf.invoice', ['record' => $record, 'invoiceItems' => $invoiceItems, 'total' => $total, 'index' => $index, 'config' => $paperConfig])
            ->setOption(['defaultFont' => 'sans-serif'])
            ->setPaper('a4', 'portrait')
            ->output();
    }
}
