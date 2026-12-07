<?php

namespace App\Filament\Admin\Resources\Products;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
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
                        TextEntry::make('name_preview')
                            ->label('Nama Produk')
                            ->state(fn (Get $get): string => static::generateProductName($get)),
                        Hidden::make('name')
                            ->default(fn (Get $get): string => static::generateProductName($get))
                            ->mutateStateForValidationUsing(fn (Get $get): string => static::generateProductName($get))
                            ->dehydrateStateUsing(fn (Get $get): string => static::generateProductName($get))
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
                        TextEntry::make('code')
                            ->label('Kode MMJ')
                            ->inlineLabel()
                            ->state(function (Product $record) {
                                return $record->code;
                            }),
                        TextEntry::make('education_subject')
                            ->label('Mata Pelajaran')
                            ->inlineLabel()
                            ->state(function (Product $record) {
                                return $record->educationSubject->name;
                            }),
                        TextEntry::make('education_grade')
                            ->label('Jenjang Kelas')
                            ->inlineLabel()
                            ->state(function (Product $record) {
                                return $record->educationLevel->name . ' - ' . $record->educationClass->name;
                            }),
                        TextEntry::make('curriculum')
                            ->label('Kurikulum')
                            ->inlineLabel()
                            ->state(function (Product $record) {
                                return $record->curriculum->name;
                            }),
                        TextEntry::make('semester')
                            ->label('Semester')
                            ->inlineLabel()
                            ->state(function (Product $record) {
                                return $record->semester->name;
                            }),
                        TextEntry::make('type')
                            ->label('Tipe')
                            ->inlineLabel()
                            ->state(function (Product $record) {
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
            ->lazyLoaded();
    }

    protected static function generateProductName(Get $get): string
    {
        $semester = ($semesterId = $get('semester_id')) ? Semester::find($semesterId) : null;
        $curriculum = ($curriculumId = $get('curriculum_id')) ? Curriculum::find($curriculumId) : null;
        $level = ($educationLevelId = $get('education_level_id')) ? EducationLevel::find($educationLevelId) : null;
        $class = ($educationClassId = $get('education_class_id')) ? EducationClass::find($educationClassId) : null;
        $subject = ($educationSubjectId = $get('education_subject_id')) ? EducationSubject::find($educationSubjectId) : null;
        $type = ($typeId = $get('type_id')) ? Type::find($typeId) : null;

        $levelName = $level->name ?? '-';
        $className = $class->name ?? '-';
        $subjectName = $subject->name ?? '-';
        $curriculumName = $curriculum->name ?? '-';
        $semesterName = $semester->name ?? '-';
        $typeName = $type->name ?? '-';

        $levelCode = $level->code ?? '-';
        $curriculumCode = $curriculum->code ?? '-';
        $subjectCode = $subject->code ?? '-';
        $classCode = $class->code ?? '-';
        $semesterCode = $semester->code ?? '-';
        $typeCode = $type->code ?? '-';

        return "{$levelName} - KELAS {$className} - {$subjectName} - KURIKULUM {$curriculumName} - {$semesterName} - ({$typeName})  |  C-{$levelCode}{$curriculumCode}{$subjectCode}{$classCode}{$semesterCode}/{$typeCode}";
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
