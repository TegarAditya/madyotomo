<?php

namespace App\Filament\Admin\Resources\InvoiceReports;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Fieldset;
use Filament\Forms\Components\Placeholder;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Filament\Admin\Resources\InvoiceReports\Pages\ListInvoiceReports;
use App\Filament\Admin\Resources\InvoiceReports\Pages\CreateInvoiceReport;
use App\Filament\Admin\Resources\InvoiceReports\Pages\ViewInvoiceReport;
use App\Filament\Admin\Resources\InvoiceReports\Pages\EditInvoiceReport;
use DateTime;
use App\Filament\Admin\Resources\InvoiceReports\RelationManagers\InvoicesRelationManager;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceReport;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

class InvoiceReportResource extends Resource
{
    protected static ?string $model = InvoiceReport::class;

    protected static ?string $modelLabel = 'Rekap Invoice';

    protected static ?int $navigationSort = 4;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Master Order';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Rekap Invoice')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        Fieldset::make()
                            ->columnSpanFull()
                            ->label('Nomor Dokumen')
                            ->schema([
                                Placeholder::make('document_number_create')
                                    ->hiddenLabel()
                                    ->visibleOn('create')
                                    ->content(function (Get $get, Set $set) {
                                        if ($get('entry_date') && $get('customer_id')) {
                                            $document_number = (new static)->getInvoiceReportNumber($get('entry_date'), $get('customer_id'));

                                            $set('document_number', $document_number);

                                            return $document_number;
                                        }

                                        return 'Lengkapi kolom di bawah ini';
                                    }),
                                Placeholder::make('document_number_view')
                                    ->hiddenLabel()
                                    ->hiddenOn('create')
                                    ->content(fn ($record) => $record->document_number),
                                Hidden::make('document_number'),
                            ]),
                        Fieldset::make()
                            ->columnSpanFull()
                            ->label('Detail')
                            ->visibleOn('view')
                            ->schema([
                                Placeholder::make('customer')
                                    ->label('Pelanggan')
                                    ->content(fn ($record) => $record->customer->name),
                                Placeholder::make('entry_date')
                                    ->label('Tanggal Buat')
                                    ->content(fn ($record) => $record->entry_date),
                                Placeholder::make('start_date')
                                    ->label('Tanggal Awal')
                                    ->content(fn ($record) => $record->start_date),
                                Placeholder::make('end_date')
                                    ->label('Tanggal Akhir')
                                    ->content(fn ($record) => $record->end_date),
                                Placeholder::make('description')
                                    ->label('Deskripsi')
                                    ->content(fn ($record) => $record->description)
                                    ->columnSpanFull(),
                            ]),
                        Fieldset::make()
                            ->columnSpanFull()
                            ->label('Detail')
                            ->hiddenOn('view')
                            ->schema([
                                Select::make('customer_id')
                                    ->label('Pelanggan')
                                    ->relationship('customer', 'name')
                                    ->default(Customer::count() === 1 ? Customer::first()->getKey() : null)
                                    ->live()
                                    ->required(),
                                DatePicker::make('entry_date')
                                    ->label('Tanggal Buat')
                                    ->live()
                                    ->required(),
                                DatePicker::make('start_date')
                                    ->label('Tanggal Awal')
                                    ->live()
                                    ->required(),
                                DatePicker::make('end_date')
                                    ->label('Tanggal Akhir')
                                    ->live()
                                    ->required(),
                                Textarea::make('description')
                                    ->label('Deskripsi')
                                    ->default('-')
                                    ->required()
                                    ->columnSpanFull(),
                            ]),
                        Fieldset::make()
                            ->columnSpanFull()
                            ->label('Ringkasan Transaksi')
                            ->columns(3)
                            ->schema([
                                Placeholder::make('total_quantity')
                                    ->label('Total Jumlah')
                                    ->content(function ($get) {
                                        if ($get('start_date') && $get('end_date')) {
                                            $start = $get('start_date');
                                            $end = $get('end_date');

                                            $total = Invoice::whereBetween('entry_date', [$start, $end])->get()->map(function (Invoice $invoice) {
                                                return $invoice->order->order_products->sum('quantity');
                                            })->sum();

                                            $total = number_format($total, 0, ',', '.');

                                            return new HtmlString("<p class='text-2xl'><strong>{$total}</strong></p>");
                                        }

                                        return 'Data belum lengkap';
                                    }),
                                Placeholder::make('average_price')
                                    ->label('Rata-rata (dibulatkan)')
                                    ->content(function ($get) {
                                        if ($get('start_date') && $get('end_date')) {
                                            $start = $get('start_date');
                                            $end = $get('end_date');

                                            $average = Invoice::whereBetween('entry_date', [$start, $end])->avg('price');

                                            $total = number_format($average, 2, ',', '.');

                                            return new HtmlString("<p class='text-2xl'><strong>Rp {$total}</strong></p>");
                                        }

                                        return 'Data belum lengkap';
                                    }),
                                Placeholder::make('total_amount')
                                    ->label('Total Transaksi')
                                    ->content(function ($get) {
                                        if ($get('start_date') && $get('end_date')) {
                                            $start = $get('start_date');
                                            $end = $get('end_date');

                                            $total = Invoice::whereBetween('entry_date', [$start, $end])->get()->map(function (Invoice $invoice) {
                                                return $invoice->price * $invoice->order->order_products->sum('quantity');
                                            })->sum();

                                            $total = number_format($total, 0, ',', '.');

                                            return new HtmlString("<p class='text-2xl'><strong>Rp {$total},00</strong></p>");
                                        }

                                        return 'Data belum lengkap';
                                    }),
                            ]),
                    ]),
                Section::make('Daftar Invoice Terkait')
                    ->columnSpanFull()
                    ->visibleOn('create')
                    ->schema([
                        Placeholder::make('invoices')
                            ->hiddenLabel()
                            ->content(function (callable $get) {
                                $start = $get('start_date');
                                $end = $get('end_date');

                                return Invoice::whereBetween('entry_date', [$start, $end])->orderBy('entry_date')->get()->map(function (Invoice $invoice) {
                                    return $invoice->document_number;
                                })->implode(', ');
                            })
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('document_number')
                    ->label('Nomor Dokumen')
                    ->searchable(),
                TextColumn::make('customer.code')
                    ->label('Pelanggan')
                    ->tooltip(fn ($record) => $record->customer->name)
                    ->searchable(),
                TextColumn::make('entry_date')
                    ->label('Tanggal Dibuat')
                    ->date('d-m-Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label('Tanggal Awal')
                    ->date('d-m-Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label('Tanggal Akhir')
                    ->date('d-m-Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('Export')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(fn ($record) => $record->getInvoiceReportDocument($record->start_date, $record->end_date)),
                ViewAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('entry_date', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoiceReports::route('/'),
            'create' => CreateInvoiceReport::route('/create'),
            'view' => ViewInvoiceReport::route('/{record}'),
            'edit' => EditInvoiceReport::route('/{record}/edit'),
        ];
    }

    protected function getInvoiceReportNumber(string $entryDate, int $customerId): string
    {
        $latestOrder = InvoiceReport::orderBy('created_at', 'desc')->first()->document_number ?? null;
        $latestNumber = (int) (strpos($latestOrder, '/') !== false ? substr($latestOrder, 0, strpos($latestOrder, '/')) : 0);

        $used_number = (Invoice::all()->first()) ? $latestNumber + 1 : 1;
        $customer = Customer::find($customerId)->code ?? 'XXX';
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

        $document_number = "{$used_number}/MT/RTJC/{$customer}/{$romanMonth}/{$year}";

        return $document_number;
    }
}
