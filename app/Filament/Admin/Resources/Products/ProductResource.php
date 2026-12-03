<?php

namespace App\Filament\Admin\Resources\Products;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Hidden;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ExportAction;
use App\Filament\Admin\Resources\Products\Pages\ManageProducts;
use App\Filament\Admin\Resources\Products\Pages\ViewProducts;
use App\Filament\Admin\Resources\Products\RelationManagers\OrderProductsRelationManager;
use App\Filament\Exports\ProductExporter;
use App\Filament\Imports\ProductImporter;
use App\Models\Curriculum;
use App\Models\EducationClass;
use App\Models\EducationLevel;
use App\Models\EducationSubject;
use App\Models\Product;
use App\Models\Semester;
use App\Models\Type;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string | \UnitEnum | null $navigationGroup = 'Master Produksi';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-beaker';

    protected static bool $shouldRegisterNavigation = true;

    protected static ?string $modelLabel = 'Produk';

    protected static ?Product $lastProduct = null;

    public static function getLastProduct(): ?Product
    {
        return self::$lastProduct ??= Product::latest('created_at')->first();
    }

    public static function form(Schema $schema): Schema
    {
        if (static::getLastProduct()) {
            static::$lastProduct = static::getLastProduct();
        }

        return $schema
            ->components([
                Section::make()
                    ->columnSpanFull()
                    ->columns([
                        'md' => 4,
                        'sm' => 1,
                    ])
                    ->hiddenOn(['view'])
                    ->schema([
                        Select::make('semester_id')
                            ->label('Semester')
                            ->searchable()
                            ->options(
                                Semester::all()->pluck('name', 'id'),
                            )
                            ->default(fn () => session('product_form.semester_id') ?? static::$lastProduct?->semester_id)
                            ->columnSpan([
                                'md' => 2,
                                'sm' => 1,
                            ])
                            ->live()
                            ->required(),
                        Select::make('curriculum_id')
                            ->label('Kurikulum')
                            ->searchable()
                            ->options(
                                Curriculum::all()->pluck('name', 'id'),
                            )
                            ->default(fn () => session('product_form.curriculum_id') ?? static::$lastProduct?->curriculum_id)
                            ->live()
                            ->required(),
                        Select::make('education_level_id')
                            ->label('Jenjang')
                            ->searchable()
                            ->options(
                                EducationLevel::all()->pluck('name', 'id')
                            )
                            ->default(fn () => session('product_form.education_level_id') ?? static::$lastProduct?->education_level_id)
                            ->live()
                            ->required(),
                        Select::make('education_subject_id')
                            ->label('Mata Pelajaran')
                            ->searchable()
                            ->default(fn () => session('product_form.education_subject_id') ?? static::$lastProduct?->education_subject_id)
                            ->columnSpan([
                                'md' => 2,
                                'sm' => 1,
                            ])
                            ->options(
                                EducationSubject::all()->pluck('name', 'id')
                            )
                            ->live()
                            ->required(),
                        Select::make('education_class_id')
                            ->label('Kelas')
                            ->searchable()
                            ->options(
                                EducationClass::all()->pluck('name', 'id')
                            )
                            ->default(fn () => session('product_form.education_class_id') ?? static::$lastProduct?->education_class_id)
                            ->live()
                            ->required(),
                        Select::make('type_id')
                            ->name('Type')
                            ->searchable()
                            ->live()
                            ->options(
                                Type::all()->pluck('name', 'id'),
                            )
                            ->default(fn () => session('product_form.type_id') ?? static::$lastProduct?->type_id)
                            ->required(),
                    ]),
                Section::make()
                    ->columnSpanFull()
                    ->columns(1)
                    ->hiddenOn(['view'])
                    ->schema([
                        Placeholder::make('name')
                            ->label('Nama Produk')
                            ->content(function (callable $set, $get) {
                                $semester_id = $get('semester_id');
                                $curriculum_id = $get('curriculum_id');
                                $education_level_id = $get('education_level_id');
                                $type_id = $get('type_id');

                                $semester = Semester::find($semester_id)->name ?? '-';
                                $semesterCode = Semester::find($semester_id)->code ?? '-';
                                $curriculum = Curriculum::find($curriculum_id)->name ?? '-';
                                $curriculumCode = Curriculum::find($curriculum_id)->code ?? '-';
                                $level = EducationLevel::find($education_level_id)->name ?? '-';
                                $levelCode = EducationLevel::find($education_level_id)->code ?? '-';
                                $class = EducationClass::find($get('education_class_id'))->name ?? '-';
                                $classCode = EducationClass::find($get('education_class_id'))->code ?? '-';
                                $subject = EducationSubject::find($get('education_subject_id'))->name ?? '-';
                                $subjectCode = EducationSubject::find($get('education_subject_id'))->code ?? '-';
                                $type = Type::find($type_id)->name ?? '-';
                                $typeCode = Type::find($type_id)->code ?? '-';

                                $productName = "{$level} - KELAS {$class} - {$subject} - KURIKULUM {$curriculum} - {$semester} - ({$type})  |  C-{$levelCode}{$curriculumCode}{$subjectCode}{$classCode}{$semesterCode}/{$typeCode}";

                                $set('name', $productName);

                                return $productName;
                            }),
                        Hidden::make('name')
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'The product has already been registered.',
                            ]),
                    ]),
                Section::make()
                    ->columnSpanFull()
                    ->columns(2)
                    ->visibleOn(['view'])
                    ->schema([
                        Placeholder::make('code')
                            ->label('Kode MMJ')
                            ->inlineLabel()
                            ->content(function (Product $record) {
                                return $record->code;
                            }),
                        Placeholder::make('education_subject')
                            ->label('Mata Pelajaran')
                            ->inlineLabel()
                            ->content(function (Product $record) {
                                return $record->educationSubject->name;
                            }),
                        Placeholder::make('education_grade')
                            ->label('Jenjang Kelas')
                            ->inlineLabel()
                            ->content(function (Product $record) {
                                return $record->educationLevel->name . ' - ' . $record->educationClass->name;
                            }),
                        Placeholder::make('curriculum')
                            ->label('Kurikulum')
                            ->inlineLabel()
                            ->content(function (Product $record) {
                                return $record->curriculum->name;
                            }),
                        Placeholder::make('semester')
                            ->label('Semester')
                            ->inlineLabel()
                            ->content(function (Product $record) {
                                return $record->semester->name;
                            }),
                        Placeholder::make('type')
                            ->label('Tipe')
                            ->inlineLabel()
                            ->content(function (Product $record) {
                                return $record->type->name;
                            }),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode MMJ'),
                TextColumn::make('educationSubject.name')
                    ->label('Mapel')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('curriculum.code')
                    ->label('Kurikulum')
                    ->formatStateUsing(function (string $state) {
                        return Curriculum::firstWhere('code', $state)->name;
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('educationClass.name')
                    ->label('Kelas')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('educationLevel.name')
                    ->label('Jenjang')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('semester.name')
                    ->label('Semester')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type.name')
                    ->searchable()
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
                TrashedFilter::make(),
                SelectFilter::make('educationSubject')
                    ->label('Mapel')
                    ->searchable()
                    ->relationship('educationSubject', 'name'),
                SelectFilter::make('type')
                    ->label('Tipe')
                    ->searchable()
                    ->relationship('type', 'name'),
                SelectFilter::make('semester')
                    ->label('Semester')
                    ->relationship('semester', 'name'),
                SelectFilter::make('educationLevel')
                    ->label('Jenjang')
                    ->relationship('educationLevel', 'name'),
                SelectFilter::make('educationClass')
                    ->label('Kelas')
                    ->relationship('educationClass', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    DeleteAction::make(),
                    ForceDeleteAction::make(),
                ]),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->headerActions([
                ImportAction::make()
                    ->importer(ProductImporter::class),
                ExportAction::make()
                    ->exporter(ProductExporter::class),
            ])
            ->defaultSort('created_at', 'desc')
            ->deferLoading();
    }

    protected function getProductCode($product): string
    {
        $semester = Semester::find($product->semester_id)->code ?? '-';
        $curriculum = Curriculum::find($product->curriculum_id)->code ?? '-';
        $level = EducationLevel::find($product->education_level_id)->code ?? '-';
        $class = EducationClass::find($product->education_class_id)->code ?? '-';
        $subject = EducationSubject::find($product->education_subject_id)->code ?? '-';
        $type = Type::find($product->type_id)->code ?? '-';

        return "C-{$level}{$curriculum}{$subject}{$class}{$semester}/{$type}";
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProducts::route('/'),
            'view' => ViewProducts::route('/{record}'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            OrderProductsRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
