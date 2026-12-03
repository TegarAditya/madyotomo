<?php

namespace App\Filament\Admin\Pages;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use App\Models\Machine;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use App\Models\OrderProduct;
use App\Models\ProductReport;
use Auth;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class ReportSummary extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static string | \UnitEnum | null $navigationGroup = 'Master Produksi';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Rekap Produksi';

    protected string $view = 'filament.admin.pages.report-summary';

    public function table(Table $table): Table
    {
        return $table
            ->query(ProductReport::query()->whereHas('spk'))
            ->columns([
                TextColumn::make('spk.order.proof_number')
                    ->label('No. SPK')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('spk.order.name')
                    ->sortable()
                    ->label('Order'),
                TextColumn::make('products')
                    ->label('Produk')
                    ->weight(FontWeight::SemiBold)
                    ->default(fn($record) => new HtmlString($this->getProductsName($record))),
                TextColumn::make('success_count')
                    ->label('Hasil Baik')
                    ->weight(FontWeight::Bold)
                    ->formatStateUsing(fn($record) => new HtmlString($this->getResult($record)))
                    ->summarize([
                        Summarizer::make()
                            ->label('Total')
                            ->using(fn($query): int => $query->sum('success_count') * 2)
                            ->formatStateUsing(fn($state) => formatNumber($state)),
                    ])
                    ->sortable(),
                TextColumn::make('duration')
                    ->label('Durasi Produksi')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn($record) => $record->status ? 'success' : 'info')
                    ->formatStateUsing(fn($record) => $record->status ? 'Selesai' : 'Belum Selesai')
                    ->sortable(),
                TextColumn::make('machine.name')
                    ->label('Mesin')
                    ->sortable(),
                TextColumn::make('date')
                    ->label('Tanggal Produksi')
                    ->sortable()
                    ->date(),
            ])
            ->filters([
                Filter::make('date')
                    ->label('Tanggal Produksi')
                    ->form([
                        DatePicker::make('date')
                            ->label('Tanggal Produksi')
                            ->suffixIcon('heroicon-o-calendar'),
                    ])
                    ->query(function ($query, $data) {
                        if (! $data['date']) {
                            return $query;
                        } else {
                            return $query->whereDate('date', $data['date']);
                        }
                    })
                    ->indicateUsing(function (array $data): ?string {
                        if (! $data['date']) {
                            return null;
                        }

                        return 'Diproduksi pada ' . Carbon::parse($data['date'])->toFormattedDateString();
                    }),
                SelectFilter::make('machine_id')
                    ->label('Mesin')
                    ->options(fn() => Machine::pluck('name', 'id')->toArray()),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        1 => 'Selesai',
                        0 => 'Belum Selesai',
                    ]),
            ])
            ->recordActions([
                Action::make('Lihat Order')
                    ->button()
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->visible(fn() => Auth::user()->hasRole('super_admin'))
                    ->url(fn($record) => route('filament.admin.resources.orders.view', ['record' => $record->spk->order])),
                Action::make('Lihat Laporan')
                    ->button()
                    ->icon('heroicon-o-document-text')
                    ->color('info')
                    ->url(fn($record) => route('filament.operator.resources.spks.report', ['record' => $record->spk])),
            ])
            ->toolbarActions([
                BulkAction::make('Tandai Selesai')
                    ->button()
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->action(fn(Collection $records) => $records->each->update(['status' => true])),
                BulkAction::make('Tandai Belum Selesai')
                    ->button()
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->action(fn(Collection $records) => $records->each->update(['status' => false])),
            ])
            ->defaultSort('created_at', 'desc');
    }

    protected function getProductsName(ProductReport $record): string
    {
        return collect($record->spkProduct->order_products)->map(function ($product) {
            return OrderProduct::find($product)->product->short_name;
        })->implode('<hr>');
    }

    protected function getResult(ProductReport $record): string
    {
        if (collect($record->spkProduct->order_products)->count() > 1) {
            $count = $record->success_count;

            return new HtmlString("{$count}<hr>{$count}");
        } else {
            return $record->success_count * 2;
        }
    }
}
