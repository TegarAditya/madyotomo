<?php

namespace App\Filament\Operator\Resources\Spks;

use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Actions\Action;
use Filament\Support\Enums\Width;
use Filament\Tables\Grouping\Group;
use Filament\Schemas\Components\Section;
use App\Filament\Operator\Resources\Spks\Pages\ListSpks;
use App\Filament\Operator\Resources\Spks\Pages\EditSpk;
use App\Filament\Operator\Resources\Spks\Pages\FillReport;
use App\Models\OrderProduct;
use App\Models\Spk;
use Carbon\Carbon;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class SpkResource extends Resource
{
    protected static ?string $model = Spk::class;

    protected static ?string $modelLabel = 'Laporan';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order.proof_number')
                    ->label('Nomor SPK Order')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('report_number')
                    ->label('Nomor Laporan')
                    ->sortable()
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('order.name')
                    ->label('Nama Order')
                    ->sortable()
                    ->searchable(),
                TextColumn::make('entry_date')
                    ->label('Tanggal Masuk')
                    ->date('l, j F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('deadline_date')
                    ->label('Tanggal Deadline')
                    ->date('l, j F Y', 'Asia/Jakarta')
                    ->sortable(),
                TextColumn::make('paper_config')
                    ->label('Konfigurasi Kertas')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('configuration')
                    ->label('Konfigurasi')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('print_type')
                    ->label('Jenis Cetak')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('spare')
                    ->label('Spare')
                    ->numeric()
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
                Filter::make('only_has_order')
                    ->label('Hanya SPK yang memiliki order')
                    ->query(fn (Builder $query) => $query->whereHas('order', fn (Builder $query) => $query->withTrashed())),
            ])
            ->recordActions([
                Action::make('Detail')
                    ->button()
                    ->icon('heroicon-o-information-circle')
                    ->modalSubmitAction(false)
                    ->modalCancelAction(false)
                    ->modalHeading()
                    ->stickyModalHeader()
                    ->modalWidth(Width::FiveExtraLarge)
                    ->schema(fn (Spk $record) => self::generateInfolist($record)),
                Action::make('Laporan')
                    ->button()
                    ->label('Laporan')
                    ->icon('heroicon-o-document-text')
                    ->color('primary')
                    ->url(fn (Spk $record) => url('operator/spks/'.$record->id.'/fill-report')),
            ])
            ->toolbarActions([
                // Tables\Actions\BulkActionGroup::make([
                //     Tables\Actions\DeleteBulkAction::make(),
                // ]),
            ])
            ->groups([
                Group::make('order.name')
                    ->label('Order')
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(fn (Spk $record) => $record->order->name.' - '.$record->order->document_number)
                    ->collapsible(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (Spk $record) => url('operator/spks/'.$record->id.'/fill-report'))
            ->recordAction(null);
    }

    public static function generateInfolist(Spk $record): array
    {
        $spkProducts = $record->spkProducts->pluck('order_products');
        $infolist = [];

        foreach ($spkProducts as $spkProduct) {
            $productName = '';
            $totalQuantity = 0;
            $spare = $record->spare;

            foreach ($spkProduct as $index => $productId) {
                $product = OrderProduct::find($productId)->product;
                $productName .= $product->educationSubject->name.' - '.$product->educationClass->name;

                // Append separator unless it's the last product
                if ($index < count($spkProduct) - 1) {
                    $productName .= '&nbsp;&nbsp; | &nbsp;&nbsp;';
                }

                $oplage = OrderProduct::find($productId)->quantity;
                $productQuantity = $oplage + $spare;
                $totalQuantity += $productQuantity / 2;
            }

            $productNameHtml = new HtmlString('<span class="font-reguler">'.$productName.'</span>');

            $infolist[] = Section::make($productNameHtml)
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('id')
                        ->label('RIM')
                        ->formatStateUsing(fn () => formatReam($totalQuantity)),
                    TextEntry::make('id')
                        ->label('PLANO')
                        ->formatStateUsing(fn () => new HtmlString('<span class="font-bold text-lg">'.formatNumber($totalQuantity / 2).'<span class="font-thin text-sm"> sheet</span></span>')),
                    TextEntry::make('id')
                        ->label('1/2 PLANO')
                        ->formatStateUsing(fn () => new HtmlString('<span class="font-bold text-lg">'.formatNumber($totalQuantity).'<span class="font-thin text-sm"> sheet</span></span>')),
                    TextEntry::make('id')
                        ->label('HASIL')
                        ->formatStateUsing(fn () => new HtmlString('<span class="font-bold text-lg">'.formatNumber($oplage).'<span class="font-thin text-sm"> sheet</span></span>')),
                ])
                ->columns(['md' => 4]);
        }

        return [
            Section::make('Informasi SPK')
                ->columnSpanFull()
                ->columns(['md' => 2])
                ->schema([
                    TextEntry::make('order.name')
                        ->label('Order')
                        ->inlineLabel()
                        ->formatStateUsing(fn ($record) => $record->order->name ?? '-'),
                    TextEntry::make('order.document_number')
                        ->label('Nomor Order')
                        ->inlineLabel()
                        ->formatStateUsing(fn ($record) => $record->order->document_number ?? '-'),
                    TextEntry::make('document_number')
                        ->label('Nomor SPK')
                        ->inlineLabel()
                        ->formatStateUsing(fn ($record) => $record->document_number ?? '-'),
                    TextEntry::make('report_number')
                        ->label('Nomor Laporan')
                        ->inlineLabel()
                        ->formatStateUsing(fn ($record) => $record->report_number ?? '-'),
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
            Section::make('Kebutuhan Kertas')
                ->columnSpanFull()
                ->description('Kebutuhan kertas termasuk spare')
                ->schema($infolist),
        ];
    }

    public static function getRelations(): array
    {
        return [
            // Define the relations here
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSpks::route('/'),
            // 'create' => Pages\CreateSpk::route('/create'),
            'edit' => EditSpk::route('/{record}/edit'),
            'report' => FillReport::route('/{record}/fill-report'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
