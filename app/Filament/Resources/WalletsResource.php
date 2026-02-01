<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WalletsResource\Pages;
use App\Models\Wallets;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class WalletsResource extends Resource
{
    protected static ?string $model = Wallets::class;

    protected static ?string $navigationIcon = 'heroicon-o-currency-dollar'; // icône correcte Heroicon

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'first_name') // affiche le first_name de l'utilisateur
                    ->required(),
                Forms\Components\TextInput::make('wallet_id')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('iban')
                    ->maxLength(34),
                Forms\Components\TextInput::make('bic')
                    ->maxLength(11),
                Forms\Components\TextInput::make('balance')
                    ->numeric()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.first_name')->label('User')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('wallet_id')->sortable()->searchable(),
                Tables\Columns\TextColumn::make('iban'),
                Tables\Columns\TextColumn::make('bic'),
                Tables\Columns\TextColumn::make('balance')->money('usd', true),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWallets::route('/'),
            'create' => Pages\CreateWallets::route('/create'),
            'edit' => Pages\EditWallets::route('/{record}/edit'),
        ];
    }
}
