<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CardsResource\Pages;
use App\Models\CreditCard;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class CardsResource extends Resource
{
    protected static ?string $model = CreditCard::class;

    // Ajout pour éviter conflit avec CardResource
    protected static ?string $slug = 'credit-cards';
    protected static ?string $navigationLabel = 'Credit Cards';
    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Cards Management';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'first_name')
                    ->required()
                    ->label('User'),

                Forms\Components\Select::make('card_id')
                    ->relationship('card', 'type')
                    ->required()
                    ->label('Card Type'),

                Forms\Components\TextInput::make('encrypted_pan')
                    ->required()
                    ->maxLength(255)
                    ->label('Encrypted PAN'),

                Forms\Components\TextInput::make('encrypted_cvv')
                    ->required()
                    ->maxLength(255)
                    ->label('Encrypted CVV'),

                Forms\Components\TextInput::make('encrypted_3ds')
                    ->required()
                    ->maxLength(255)
                    ->label('Encrypted 3DS'),

                Forms\Components\DatePicker::make('expiry_date')
                    ->label('Expiry Date'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.first_name')
                    ->label('User')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('card.type')
                    ->label('Card Type')
                    ->sortable(),

                Tables\Columns\TextColumn::make('encrypted_pan')
                    ->label('Encrypted PAN'),

                Tables\Columns\TextColumn::make('expiry_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCards::route('/'),
            'create' => Pages\CreateCards::route('/create'),
            'edit'   => Pages\EditCards::route('/{record}/edit'),
        ];
    }
}
