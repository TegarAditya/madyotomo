<?php

namespace App\Filament\Admin\Resources\Orders\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Actions\CreateAction;
use Filament\Actions\Action;
use Filament\Actions\RestoreAction;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use App\Filament\Operator\Resources\Spks\SpkResource;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Spk;
use Barryvdh\DomPDF\Facade\Pdf;
use DateTime;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use stdClass;

class SpksRelationManager extends RelationManager
{
    protected static string $relationship = 'spks';

    protected static ?string $title = 'SPK';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Placeholder::make('document_number_ph')
                    ->label('Nomor SPK')
                    ->visibleOn(['create'])
                    ->content(function (callable $set, $get) {

                        $nomor_order = $this->getOwnerRecord()->document_number;
                        $nomor = substr($nomor_order, 0, strpos($nomor_order, '/'));
                        $month = (new DateTime('@'.strtotime($get('entry_date'))))->format('m');
                        $year = (new DateTime('@'.strtotime($get('entry_date'))))->format('Y');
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

                        $set('document_number', "{$nomor}/MT/SPK/{$romanMonth}/{$year}");
                        $set('report_number', "{$nomor}/MT/LP/{$romanMonth}/{$year}");

                        return "{$nomor}/MT/SPK/{$romanMonth}/{$year}";
                    }),
                Hidden::make('document_number')
                    ->visibleOn(['create']),
                TextInput::make('document_number')
                    ->visibleOn(['edit']),
                Placeholder::make('report_number_ph')
                    ->label('Nomor Laporan')
                    ->content(function ($get) {
                        return $get('report_number');
                    }),
                Hidden::make('report_number'),
                DatePicker::make('entry_date')
                    ->live()
                    ->default((new DateTime)->format('Y-m-d'))
                    ->required(),
                DatePicker::make('deadline_date')
                    ->required(),
                TextInput::make('paper_config')
                    ->required()
                    ->default($this->getOwnerRecord()->paper_config)
                    ->maxLength(255),
                TextInput::make('configuration')
                    ->label('Color config')
                    ->required()
                    ->maxLength(255),
                Select::make('print_type')
                    ->options([
                        'cetak' => 'Cetak',
                        'cetak potong' => 'Cetak & Potong',
                    ])
                    ->required(),
                TextInput::make('spare')
                    ->required()
                    ->integer()
                    ->default(0),
                RichEditor::make('note')
                    ->required()
                    ->default('-')
                    ->columnSpanFull(),
                Repeater::make('spkProducts')
                    ->relationship('spkProducts')
                    ->addActionLabel('Tambah Produk')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Select::make('order_products')
                            ->multiple()
                            ->options(
                                Order::find($this->getOwnerRecord()->id)
                                    ->order_products
                                    ->mapWithKeys(function (OrderProduct $product) {
                                        $subject = $product->product->educationSubject()->pluck('name')->implode(' ');
                                        $class = $product->product->educationClass()->pluck('name')->implode(' ');
                                        $quantity = $product->quantity;

                                        return [$product->id => $subject.' - '.$class.' - '.' ('.'oplah '.$quantity.')'];
                                    })
                            )
                            ->columnSpan(2)
                            ->live()
                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                            ->required(),
                        Placeholder::make('quantity_ph')
                            ->label('Jumlah InSheet')
                            ->content(function ($get, $set) {
                                if ($get('order_products') !== null) {
                                    $products = $get('order_products');

                                    if (count($products) === 1) {
                                        $quantity = OrderProduct::find($products[0])->quantity ?? 0 / 2;

                                        return new HtmlString("<span class='text-2xl font-bold'>{$quantity}<span class='text-sm font-thin'> sheets</span></span>");
                                    }

                                    $firstQuantity = null;
                                    $quantitiesEqual = true;
                                    foreach ($products as $product) {
                                        $orderProduct = OrderProduct::find($product);
                                        $quantity = $orderProduct ? $orderProduct->quantity / 2 : 0;

                                        if ($firstQuantity === null) {
                                            $firstQuantity = $quantity;
                                        }

                                        if ($quantity !== $firstQuantity) {
                                            $quantitiesEqual = false;
                                            break;
                                        }
                                    }

                                    $totalQuantity = $firstQuantity * count($products);

                                    if ($quantitiesEqual) {
                                        return new HtmlString(
                                            "<span class='text-2xl font-bold'>{$totalQuantity}<span class='text-sm font-thin'> sheets</span></span>"
                                        );
                                    } else {
                                        return new HtmlString("<span class='text-2xl font-bold mb-2'>{$totalQuantity}</span><br><span>Oplah tidak sama!</span>");
                                    }
                                } else {
                                    return 0;
                                }
                            }),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('document_number')
            ->columns([
                TextColumn::make('number')
                    ->label('No.')
                    ->default(fn (stdClass $rowLoop) => $rowLoop->index + 1),
                TextColumn::make('document_number')
                    ->label('Nomor SPK')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('report_number')
                    ->label('Nomor Laporan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('entry_date')
                    ->label('Tanggal Masuk')
                    ->date('l, d F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('deadline_date')
                    ->label('Tanggal Deadline')
                    ->date('l, d F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Tanggal Dibuat')
                    ->date('l, d F Y H:i:s', 'Asia/Jakarta')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                TrashedFilter::make(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Laporan')
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->url(fn (Spk $record): string => SpkResource::getUrl('report', ['record' => $record], panel: 'operator')),
                Action::make('pdf')
                    ->label('Download')
                    ->color('success')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->authorize(true)
                    ->action(function (Spk $record) {
                        return response()->streamDownload(function () use ($record) {
                            echo Pdf::loadHtml(
                                Blade::render('pdf.spk', ['record' => $record])
                            )->stream();
                        }, str_replace('/', '_', $record->document_number).'.pdf');
                    }),
                RestoreAction::make(),
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public function generateDocumentNumber() {}

    public function isReadOnly(): bool
    {
        if (Auth::user()->can('Create:Order')) {
            return false;
        }

        return true;
    }
}
