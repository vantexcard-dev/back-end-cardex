<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserPaymentMethodResource\Pages;
use App\Models\UserPaymentMethod;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserPaymentMethodResource extends Resource
{
    protected static ?string $model = UserPaymentMethod::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';
    protected static ?string $navigationGroup = 'Payments';
    protected static ?string $navigationLabel = 'Payment Methods';
    protected static ?string $pluralLabel = 'Payment Methods';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('country')
                    ->label('Country')
                    ->options([
                        'Benin' => '🇧🇯 Benin',
                        'Togo' => '🇹🇬 Togo',
                        'Ivory Coast' => '🇨🇮 Ivory Coast',
                    ])
                    ->required(),

                Forms\Components\TextInput::make('payment_method_id')
                    ->label('Method ID')
                    ->required()
                    ->maxLength(50),

                Forms\Components\TextInput::make('payment_method_name')
                    ->label('Method Name')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('payment_method_logo')
                    ->label('Logo URL')
                    ->url()
                    ->maxLength(500),

                Forms\Components\ColorPicker::make('payment_method_color')
                    ->label('Color'),

                Forms\Components\TextInput::make('fees')
                    ->label('Fees (%)')
                    ->numeric()
                    ->step(0.01)
                    ->minValue(0),

                Forms\Components\TextInput::make('min_amount')
                    ->label('Min Amount')
                    ->numeric()
                    ->minValue(0),

                Forms\Components\TextInput::make('max_amount')
                    ->label('Max Amount')
                    ->numeric()
                    ->minValue(0),

                Forms\Components\TextInput::make('url_checkout')
                    ->label('Checkout URL')
                    ->url(),

                Forms\Components\TextInput::make('url_payout')
                    ->label('Payout URL')
                    ->url(),

                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('country')
                    ->label('Country')
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_method_name')
                    ->label('Method')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\ColorColumn::make('payment_method_color')
                    ->label('Color'),

                Tables\Columns\TextColumn::make('fees')
                    ->label('Fees (%)'),

                Tables\Columns\TextColumn::make('min_amount')
                    ->label('Min'),

                Tables\Columns\TextColumn::make('max_amount')
                    ->label('Max'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('country')
                    ->options([
                        'Benin' => 'Benin',
                        'Togo' => 'Togo',
                        'Ivory Coast' => 'Ivory Coast',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUserPaymentMethods::route('/'),
            'create' => Pages\CreateUserPaymentMethod::route('/create'),
            'edit' => Pages\EditUserPaymentMethod::route('/{record}/edit'),
        ];
    }
}
