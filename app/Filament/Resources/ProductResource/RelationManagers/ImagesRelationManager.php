<?php

namespace App\Filament\Resources\ProductResource\RelationManagers;

use App\Models\ProductAttributeValue;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ImagesRelationManager extends RelationManager
{
    protected static string $relationship = 'images';

    protected static ?string $recordTitleAttribute = 'alt_text';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                FileUpload::make('path')
                    ->label('Photo')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->required(),

                TextInput::make('alt_text')
                    ->label('Description')
                    ->maxLength(255),

                Select::make('color_value_id')
                    ->label('Colour')
                    ->helperText('Leave empty to show the photo for every colour.')
                    ->options(fn () => ProductAttributeValue::query()
                        ->whereHas('attribute', fn ($q) => $q->where('slug', 'color'))
                        ->orderBy('sort_order')
                        ->pluck('value', 'id'))
                    ->placeholder('All colours'),

                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),

                Toggle::make('is_primary')
                    ->label('Main photo'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('path')->disk('public')->label('Photo'),
                Tables\Columns\TextColumn::make('alt_text')->label('Description'),
                Tables\Columns\TextColumn::make('colorValue.value')->label('Colour')->placeholder('All colours'),
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
                Tables\Columns\IconColumn::make('is_primary')->boolean()->label('Main'),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make(),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
