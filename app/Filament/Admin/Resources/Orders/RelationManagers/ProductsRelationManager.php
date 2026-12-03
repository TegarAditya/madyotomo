<?php

namespace App\Filament\Admin\Resources\Orders\RelationManagers;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use App\Models\Curriculum;
use App\Models\EducationLevel;
use App\Models\Semester;
use App\Models\Type;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('semester_id')
                    ->label('Semester')
                    ->searchable()
                    ->options(
                        Semester::all()->pluck('name', 'id'),
                    )
                    ->dehydrated(false)
                    ->live()
                    ->required(),
                Select::make('curriculum_id')
                    ->label('Kurikulum')
                    ->searchable()
                    ->options(
                        Curriculum::all()->pluck('name', 'id'),
                    )
                    ->dehydrated(false)
                    ->live()
                    ->required(),
                Select::make('education_level_id')
                    ->label('Jenjang')
                    ->searchable()
                    ->options(
                        EducationLevel::all()->pluck('name', 'id')
                    )
                    ->dehydrated(false)
                    ->live()
                    ->required(),
                Select::make('type_id')
                    ->name('Type')
                    ->searchable()
                    ->live()
                    ->options(
                        Type::all()->pluck('name', 'id'),
                    )
                    ->dehydrated(false)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('educationSubject.name')
                    ->searchable()
                    ->sortable()
                    ->label('Mapel'),
                TextColumn::make('educationClass.name')
                    ->searchable()
                    ->sortable()
                    ->label('Kelas'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
