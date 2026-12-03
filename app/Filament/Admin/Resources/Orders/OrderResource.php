<?php

namespace App\Filament\Admin\Resources\Orders;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Repeater;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\ForceDeleteBulkAction;
use App\Filament\Admin\Resources\Orders\RelationManagers\OrderProductsRelationManager;
use App\Filament\Admin\Resources\Orders\RelationManagers\SpksRelationManager;
use App\Filament\Admin\Resources\Orders\RelationManagers\DeliveryOrdersRelationManager;
use App\Filament\Admin\Resources\Orders\RelationManagers\InvoicesRelationManager;
use App\Filament\Admin\Resources\Orders\Pages\ListOrders;
use App\Filament\Admin\Resources\Orders\Pages\CreateOrder;
use App\Filament\Admin\Resources\Orders\Pages\ViewOrder;
use App\Filament\Admin\Resources\Orders\Pages\EditOrder;
use App\Models\Curriculum;
use App\Models\Customer;
use App\Models\EducationLevel;
use App\Models\Machine;
use App\Models\Order;
use App\Models\Paper;
use App\Models\Product;
use App\Models\Semester;
use App\Models\Type;
use Carbon\Carbon;
use DateTime;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Support\State\LazyLoadedStateGroup;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Master Order';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-envelope';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('order_tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Informasi Order')
                            ->columns([
                                'md' => 2,
                            ])
                            ->schema([
                                Select::make('semester_id')
                                    ->label('Semester')
                                    ->options(
                                        Semester::latest()->pluck('name', 'id'),
                                    )
                                    ->searchable()
                                    ->required()
                                    ->columnSpanFull()
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('document_number_ph')
                                    ->label('Nomor Order')
                                    ->content(function (Model $record) {
                                        return $record->document_number;
                                    })
                                    ->visibleOn(['view']),
                                TextInput::make('document_index')
                                    ->label('Nomor Order')
                                    ->default(fn() => (new static)->getLatestDocumentNumber())
                                    ->suffix(function ($set, $get, $state) {
                                        $entryDate = $get('entry_date');
                                        $customer_id = $get('customer_id');

                                        $set('document_number', $state . (new static)->getDocumentNumber($entryDate, $customer_id));

                                        return (new static)->getDocumentNumber($entryDate, $customer_id);
                                    })
                                    ->live()
                                    ->visibleOn(['create']),
                                Hidden::make('document_number')
                                    ->default('-/MT/OC/-/-/-')
                                    ->visibleOn(['create']),
                                TextInput::make('document_number')
                                    ->visibleOn(['edit']),
                                TextInput::make('proof_number')
                                    ->label('Nomor Bukti')
                                    ->required()
                                    ->visibleOn(['create', 'edit'])
                                    ->maxLength(255),
                                Placeholder::make('proof_number_ph')
                                    ->label('Nomor Bukti')
                                    ->content(function ($get) {
                                        return $get('proof_number');
                                    })
                                    ->visibleOn(['view']),
                                TextInput::make('name')
                                    ->label('Nama Order')
                                    ->required()
                                    ->visibleOn(['create', 'edit'])
                                    ->maxLength(255),
                                Placeholder::make('name_ph')
                                    ->label('Nama Order')
                                    ->content(function ($get) {
                                        return $get('name');
                                    })
                                    ->visibleOn(['view']),
                                Select::make('customer_id')
                                    ->label('Customer')
                                    ->options(
                                        Customer::all()->pluck('name', 'id'),
                                    )
                                    ->live()
                                    ->searchable()
                                    ->required()
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('customer_ph')
                                    ->label('Customer')
                                    ->content(function ($get) {
                                        return new HtmlString('<strong>' . Customer::find($get('customer_id'))->name . '</strong>');
                                    })
                                    ->visibleOn(['view']),
                                DatePicker::make('entry_date')
                                    ->label('Tanggal Masuk')
                                    ->default((new DateTime)->format('Y-m-d H:i:s'))
                                    ->live()
                                    ->required()
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('entry_date_ph')
                                    ->label('Tanggal Masuk')
                                    ->content(function ($get) {
                                        $dateString = Carbon::parse($get('entry_date'))->translatedFormat('l, j F Y');

                                        return new HtmlString('<strong>' . $dateString . '</strong>');
                                    })
                                    ->visibleOn(['view']),
                                DatePicker::make('deadline_date')
                                    ->label('Tanggal Deadline')
                                    ->required()
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('deadline_date_ph')
                                    ->label('Tanggal Deadline')
                                    ->content(function ($get) {
                                        $dateString = Carbon::parse($get('deadline_date'))->translatedFormat('l, j F Y');

                                        return new HtmlString('<strong>' . $dateString . '</strong>');
                                    })
                                    ->visibleOn(['view']),
                                Select::make('paper_id')
                                    ->label('Kertas')
                                    ->options(
                                        Paper::all()->pluck('name', 'id'),
                                    )
                                    ->searchable()
                                    ->required()
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('paper_ph')
                                    ->label('Kertas')
                                    ->content(fn($get) => Paper::find($get('paper_id'))->name)
                                    ->visibleOn(['view']),
                                Select::make('paper_config')
                                    ->label('Paper Config')
                                    ->options(
                                        Machine::distinct()->pluck('paper_config', 'paper_config'),
                                    )
                                    ->searchable()
                                    ->required()
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('paper_config_ph')
                                    ->label('Paper Config')
                                    ->content(fn($get) => $get('paper_config'))
                                    ->visibleOn(['view']),
                                TextInput::make('finished_size')
                                    ->label('Ukuran Jadi')
                                    ->required()
                                    ->suffix('cm')
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('finished_size_ph')
                                    ->label('Ukuran Jadi')
                                    ->content(fn($get) => $get('finished_size'))
                                    ->visibleOn(['view']),
                                TextInput::make('material_size')
                                    ->label('Ukuran Bahan')
                                    ->required()
                                    ->suffix('cm')
                                    ->visibleOn(['create', 'edit']),
                                Placeholder::make('material_size_ph')
                                    ->label('Ukuran Bahan')
                                    ->content(fn($get) => $get('material_size'))
                                    ->visibleOn(['view']),
                            ]),
                        Tab::make('Tambah Produk')
                            ->hiddenOn(['view'])
                            ->schema([
                                Section::make('Filter')
                                    ->columnSpanFull()
                                    ->columns(4)
                                    ->schema([
                                        Select::make('semester_id')
                                            ->label('Semester')
                                            ->searchable()
                                            ->options(
                                                Semester::all()->pluck('name', 'id'),
                                            )
                                            ->dehydrated(false)
                                            ->live(),
                                        Select::make('curriculum_id')
                                            ->label('Kurikulum')
                                            ->searchable()
                                            ->options(
                                                Curriculum::all()->pluck('name', 'id'),
                                            )
                                            ->dehydrated(false)
                                            ->live(),
                                        Select::make('education_level_id')
                                            ->label('Jenjang')
                                            ->searchable()
                                            ->options(
                                                EducationLevel::all()->pluck('name', 'id')
                                            )
                                            ->dehydrated(false)
                                            ->live(),
                                        Select::make('type_id')
                                            ->name('Type')
                                            ->searchable()
                                            ->live()
                                            ->options(
                                                Type::all()->pluck('name', 'id'),
                                            )
                                            ->dehydrated(false),
                                    ]),
                                Repeater::make('order_products')
                                    ->label('Order Produk')
                                    ->relationship()
                                    ->schema([
                                        Select::make('product_id')
                                            ->label('Produk')
                                            ->options(
                                                function ($get) {
                                                    $semester_id = $get('../../semester_id') ?? '%';
                                                    $curriculum_id = $get('../../curriculum_id') ?? '%';
                                                    $education_level_id = $get('../../education_level_id') ?? '%';
                                                    $type_id = $get('../../type_id') ?? '%';

                                                    $productData = Product::where('semester_id', 'like', $semester_id)
                                                        ->where('curriculum_id', 'like', $curriculum_id)
                                                        ->where('education_level_id', 'like', $education_level_id)
                                                        ->where('type_id', 'like', $type_id)
                                                        ->with(['educationSubject' => function ($query) {
                                                            $query->select('id', 'name');
                                                        }])
                                                        ->with('educationClass')
                                                        ->get();

                                                    $formattedData = $productData->mapWithKeys(function ($product) {
                                                        return [$product->id => $product->educationSubject->name . ' - ' . $product->educationClass->name];
                                                    });

                                                    return $formattedData;
                                                }
                                            )
                                            ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                            ->searchable()
                                            ->required(),
                                        TextInput::make('quantity')
                                            ->label('Oplah')
                                            ->required()
                                            ->live()
                                            ->integer()
                                            ->default(1),
                                    ])
                                    ->addActionLabel('Tambah Produk')
                                    ->columns(2)
                                    ->defaultItems(1),
                                Section::make('total_section')
                                    ->columnSpanFull()
                                    ->heading()
                                    ->schema([
                                        Placeholder::make('total')
                                            ->content(function ($get) {
                                                $total = collect($get('order_products'))->pluck('quantity')->map(function ($quantity) {
                                                    return intval($quantity);
                                                })->sum();

                                                return new HtmlString('<span class="font-bold text-xl">' . $total . '</span>');
                                            }),
                                    ]),
                            ]),

                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $statusGroup = LazyLoadedStateGroup::make('order-statuses')
            ->state(fn (array $records): array => Order::resolveStatusesForOrders($records));

        return $table
            ->deferLoading()
            ->columns([
                TextColumn::make('document_number')
                    ->label('Nomor Order')
                    ->searchable(isIndividual: true)
                    ->sortable(),
                TextColumn::make('proof_number')
                    ->label('Nomor Bukti')
                    ->searchable(isIndividual: true)
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama Order')
                    ->searchable(isIndividual: true)
                    ->sortable()
                    ->columnSpanFull(),
                TextColumn::make('order_products_sum_quantity')
                    ->label('Jumlah')
                    ->numeric()
                    ->sum('order_products', 'quantity')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable(),
                TextColumn::make('customer.code')
                    ->label('Customer')
                    ->tooltip(fn($record) => $record->customer->name)
                    ->searchable(isIndividual: true)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->lazyLoadedState(
                        group: $statusGroup,
                        key: fn (Order $record): string => (string) $record->getKey(),
                    )
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'SPK Dibuat' => 'primary',
                        'Cetak Sebagian' => 'info',
                        'Cetak Semua' => 'success',
                        'Surat Jalan Dibuat' => 'info',
                        'Invoice Dibuat' => 'danger',
                        default => 'gray',
                    })
                    ->icon(fn (?string $state): string => match ($state) {
                        'SPK Dibuat' => 'heroicon-o-cog',
                        'Cetak Sebagian' => 'heroicon-o-printer',
                        'Cetak Semua' => 'heroicon-o-printer',
                        'Surat Jalan Dibuat' => 'heroicon-o-truck',
                        'Invoice Dibuat' => 'heroicon-o-printer',
                        default => 'heroicon-o-clock',
                    })
                    ->toggleable(),
                TextColumn::make('paper.name')
                    ->label('Kertas')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('finished_size')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('material_size')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('entry_date')
                    ->label('Tanggal Masuk')
                    ->date('d-m-Y', 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('deadline_date')
                    ->label('Tanggal Deadline')
                    ->date('d-m-Y', 'Asia/Jakarta')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
                TrashedFilter::make(),
                Filter::make('semester')
                    ->label('Semester')
                    ->form([
                        Select::make('semester_form')
                            ->label('Semester')
                            ->options(
                                Semester::all()->pluck('name', 'id'),
                            ),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['semester_form'],
                                fn(Builder $query, $semester_id): Builder => $query
                                    ->whereDate('entry_date', '>=', Semester::find($semester_id)->start_date)
                                    ->whereDate('entry_date', '<=', Semester::find($semester_id)->end_date),
                            );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (! $data['semester_form']) {
                            return null;
                        }

                        return 'Semester: ' . Semester::find($data['semester_form'])->name;
                    }),
                SelectFilter::make('customer_id')
                    ->label('Customer')
                    ->options(
                        Customer::all()->pluck('name', 'id'),
                    ),
                Filter::make('type')
                    ->label('Tipe')
                    ->form([
                        Select::make('type_form')
                            ->label('Tipe')
                            ->options(
                                Type::all()->pluck('name', 'id'),
                            ),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['type_form'],
                                fn(Builder $query, $type_id): Builder => $query
                                    ->whereHas('orderProducts', fn(Builder $query) => $query->whereHas('product', fn(Builder $query) => $query->where('type_id', $type_id))),
                            );
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (! $data['type_form']) {
                            return null;
                        }

                        return 'Tipe: ' . Type::find($data['type_form'])->name;
                    }),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make(),
                    EditAction::make(),
                    DeleteAction::make(),
                ])->label('Aksi'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            OrderProductsRelationManager::class,
            SpksRelationManager::class,
            DeliveryOrdersRelationManager::class,
            InvoicesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'view' => ViewOrder::route('/{record}'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    protected function getLatestDocumentNumber()
    {
        $latestOrder = Order::orderBy('created_at', 'desc')->first()->document_number ?? null;
        $latestNumber = (int) (strpos($latestOrder, '/') !== false ? substr($latestOrder, 0, strpos($latestOrder, '/')) : 0);

        return $latestNumber + 1;
    }

    protected function getDocumentNumber(string $entryDate, $customer_id)
    {
        $month = (new DateTime('@' . strtotime($entryDate)))->format('m');
        $year = (new DateTime('@' . strtotime($entryDate)))->format('Y');
        $customer = Customer::find($customer_id) ? Customer::find($customer_id)->code : '-';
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

        return "/MT/OC/{$customer}/{$romanMonth}/{$year}";
    }
}
