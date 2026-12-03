<?php

namespace App\Filament\Operator\Resources\Spks\Pages;

use Filament\Support\Enums\Width;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\TextInput;
use App\Filament\Operator\Resources\Spks\SpkResource;
use App\Models\Machine;
use App\Models\OrderProduct;
use App\Models\Spk;
use App\Models\SpkProduct;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Exceptions\Halt;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

class FillReport extends Page
{
    use InteractsWithRecord;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->form->fill($this->record->productReports->toArray());
    }

    public function getTitle(): string|Htmlable
    {
        return $this->record->order->proof_number.' - '.$this->record->report_number;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('Detail')
                ->button()
                ->icon('heroicon-o-information-circle')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->modalHeading()
                ->stickyModalHeader()
                ->modalWidth(Width::FiveExtraLarge)
                ->schema(fn (Spk $record) => SpkResource::generateInfolist($record)),
            Action::make('Ringkasan')
                ->button()
                ->icon('heroicon-o-information-circle')
                ->modalSubmitAction(false)
                ->modalCancelAction(false)
                ->stickyModalHeader()
                ->modalWidth(Width::FiveExtraLarge)
                ->schema(fn (Spk $record) => $this->generateSummaryInfolist($record)),
            Action::make('view')
                ->label('Lihat SPK')
                ->visible(fn () => Auth::user()->can('View:Order'))
                ->url(route('filament.admin.resources.orders.view', ['record' => $this->record->order->id])),
        ];
    }

    protected static string $resource = SpkResource::class;

    protected string $view = 'filament.operator.resources.spk-resource.pages.fill-report';

    public ?array $data = [];

    public function reportInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->record)
            ->components([
                Section::make('Informasi SPK')
                    ->columnSpanFull()
                    ->columns(['md' => 2])
                    ->schema([
                        TextEntry::make('order.name')
                            ->label('Order')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->order->name ?? '-'),
                        TextEntry::make('order.customer')
                            ->label('Pelanggan')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->order->customer->name ?? '-'),
                        TextEntry::make('document_number')
                            ->label('Nomor Order')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->order->document_number ?? '-'),
                        TextEntry::make('document_number')
                            ->label('Nomor Laporan')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->document_number ?? '-'),
                        TextEntry::make('entry_date')
                            ->label('Tanggal Masuk')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => Carbon::parse($record->entry_date)->translatedFormat('l, j F Y')),
                        TextEntry::make('deadline_date')
                            ->label('Tanggal Deadline')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => Carbon::parse($record->deadline_date)->translatedFormat('l, j F Y')),
                        TextEntry::make('paper_config')
                            ->label('Konfigurasi Kertas')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->paper_config ?? '-'),
                        TextEntry::make('configuration')
                            ->label('Konfigurasi Warna')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->configuration ?? '-'),
                        TextEntry::make('print_type')
                            ->label('Jenis Cetak')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->print_type ?? '-'),
                        TextEntry::make('spare')
                            ->label('Spare')
                            ->inlineLabel()
                            ->formatStateUsing(fn ($record) => $record->spare ?? '-'),
                        TextEntry::make('note')
                            ->columnSpanFull()
                            ->label('Catatan')
                            ->html()
                            ->formatStateUsing(fn ($record) => $record->note ?? '-'),
                    ]),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model($this->record)
            ->components([
                Section::make('Input Laporan')
                    ->columnSpanFull()
                    ->schema([
                        Repeater::make('productReports')
                            ->relationship()
                            ->itemLabel(function ($state) {
                                if ($state['spk_order_product_id']) {
                                    return $this->getProductQuantity($state['spk_order_product_id']).' sheet';
                                }

                                return 'Oplah';
                            })
                            ->columns([
                                'sm' => 2,
                                'md' => 4,
                            ])
                            ->addActionLabel('Tambah Laporan')
                            ->defaultItems(1)
                            ->schema([
                                Select::make('spk_order_product_id')
                                    ->label('Produk')
                                    ->columnSpan([
                                        'sm' => 1,
                                        'md' => 2,
                                    ])
                                    ->options(
                                        function () {
                                            return SpkProduct::where('spk_id', $this->record->id)
                                                ->get()
                                                ->mapWithKeys(function ($spkProduct) {
                                                    $productName = '';
                                                    // $productQuantity = '';

                                                    foreach ($spkProduct->order_products as $index => $item) {
                                                        $orderProduct = OrderProduct::find($item);
                                                        $product = $orderProduct->product;
                                                        $productName .= $product->educationSubject->name.' - '.$product->educationClass->name;

                                                        if ($index < count($spkProduct->order_products) - 1) {
                                                            $productName .= ' & ';
                                                        }

                                                        // $productQuantity = number_format($orderProduct->quantity, 0, ',', '.');
                                                    }

                                                    return [$spkProduct->id => $productName];
                                                });
                                        }
                                    )
                                    ->live()
                                    ->required(),
                                Select::make('machine_id')
                                    ->label('Mesin')
                                    ->columnSpan([
                                        'sm' => 1,
                                        'md' => 2,
                                    ])
                                    ->options(Machine::all()->pluck('name', 'id')->toArray())
                                    ->required(),
                                DatePicker::make('date')
                                    ->columnSpan([
                                        'sm' => 1,
                                        'md' => 2,
                                    ])
                                    ->label('Tanggal')
                                    ->suffixIcon('heroicon-o-calendar')
                                    ->required(),
                                TimePicker::make('start_time')
                                    ->label('Jam Mulai')
                                    ->seconds(false)
                                    ->live()
                                    ->suffixIcon('heroicon-o-clock')
                                    ->required(),
                                TimePicker::make('end_time')
                                    ->label('Jam Selesai')
                                    ->seconds(false)
                                    ->afterOrEqual('start_time')
                                    ->validationMessages([
                                        'after_or_equal' => 'Jam selesai harus setelah jam mulai',
                                    ])
                                    ->disabled(fn ($get) => $get('start_time') === null)
                                    ->suffixIcon('heroicon-o-clock')
                                    ->required(),
                                TextInput::make('success_count')
                                    ->label('Jumlah Sukses')
                                    ->numeric()
                                    ->suffixIcon('heroicon-o-check')
                                    ->required(),
                                TextInput::make('error_count')
                                    ->label('Jumlah Gagal')
                                    ->numeric()
                                    ->default(0)
                                    ->suffixIcon('heroicon-o-x-mark')
                                    ->required(),
                                Select::make('status')
                                    ->label('Sudah Selesai?')
                                    ->options([
                                        0 => 'Belum Selesai',
                                        1 => 'Selesai',
                                    ])
                                    ->columnSpan([
                                        'sm' => 1,
                                        'md' => 2,
                                    ])
                                    ->required(),
                            ]),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label(__('filament-panels::resources/pages/edit-record.form.actions.save.label'))
                ->submit('save'),
        ];
    }

    public static function generateSummaryInfolist(Spk $record): array
    {
        $spkProducts = $record->spkProducts->pluck('order_products');
        $infolist = [];

        foreach ($spkProducts as $spkProduct) {
            $productName = '';
            $printed = OrderProduct::find($spkProduct[0])->raw_result;
            $oplage = 0;

            foreach ($spkProduct as $index => $productId) {
                $product = OrderProduct::find($productId)->product;
                $productName .= $product->educationSubject->name.' - '.$product->educationClass->name;

                if ($index < count($spkProduct) - 1) {
                    $productName .= '&nbsp;&nbsp; | &nbsp;&nbsp; ';
                }

                $oplage += OrderProduct::find($productId)->quantity / 2;
            }

            $productNameHtml = new HtmlString('<span class="font-thin">'.$productName.'</span>');

            $infolist[] = TextEntry::make('id')
                ->label(fn () => $productNameHtml)
                ->inlineLabel()
                ->columnSpanFull()
                ->formatStateUsing(fn () => new HtmlString('<span class="font-bold">'.formatNumber($printed).'&nbsp/&nbsp'.formatNumber($oplage).'</span>'));
        }

        return $infolist;
    }

    protected function getProductQuantity(int $id): string
    {
        $spkProduct = SpkProduct::find($id);
        $totalQuantity = '';
        $spare = SpkProduct::find($id)->spk->spare;

        foreach ($spkProduct->order_products as $productId) {
            $productQuantity = OrderProduct::find($productId)->quantity + $spare;
            $totalQuantity = number_format($productQuantity, 0, ',', '.');
        }

        return $totalQuantity;
    }

    /**
     * Saves the user detail form data.
     */
    public function save(): void
    {
        try {
            $data = $this->form->getState();

            $hasReportArray = fn () => count($this->data['productReports']) > 0;
            $hasReportData = fn () => $this->record->productReports->count() > 0;

            if ($hasReportData) {
                if ($hasReportArray) {
                    $this->record->update($data);
                } else {
                    $this->record->productReports()->delete();
                }
            } else {
                if ($hasReportArray) {
                    $this->record->create($data);
                }
            }
        } catch (Halt $exception) {
            return;
        }

        Notification::make()
            ->success()
            ->title(__('filament-panels::resources/pages/edit-record.notifications.saved.title'))
            ->send();
    }

    public static function canAccess(array $parameters = []): bool
    {
        return true;
    }
}
