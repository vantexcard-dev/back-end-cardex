<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HistoriqueResource\Pages;
use App\Models\Historique;
use Filament\Forms;
use Filament\Resources\Form;
use Filament\Resources\Resource;
use Filament\Resources\Table as ResourceTable;
use Filament\Tables;

class HistoriqueResource extends Resource
{
    protected static ?string $model = Historique::class;

    protected static ?string $navigationLabel = 'Historiques';
    protected static ?string $pluralModelLabel = 'Historiques';
    protected static ?string $modelLabel = 'Historique';

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('transaction_id')->required(),
                Forms\Components\TextInput::make('account_id')->required(),
                Forms\Components\TextInput::make('card_id'),
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name')
                    ->nullable(),
                Forms\Components\TextInput::make('type')->required(),
                Forms\Components\TextInput::make('group')->required(),
                Forms\Components\DateTimePicker::make('date')->required(),
                Forms\Components\DateTimePicker::make('purchase_date'),
                Forms\Components\TextInput::make('transaction_amount')->numeric()->required(),
                Forms\Components\TextInput::make('transaction_currency_code')->required(),
                Forms\Components\TextInput::make('account_amount')->numeric()->required(),
                Forms\Components\TextInput::make('account_currency_code')->required(),
                Forms\Components\TextInput::make('total_amount')->numeric()->required(),
                Forms\Components\TextInput::make('exchange_rate')->numeric(),
                Forms\Components\TextInput::make('amount_xof')->numeric(),
                Forms\Components\TextInput::make('amount_formatted'),
                Forms\Components\TextInput::make('payment_method'),
                Forms\Components\TextInput::make('payment_provider'),
                Forms\Components\TextInput::make('payment_reference'),
                Forms\Components\Toggle::make('wallet_transaction'),
                Forms\Components\TextInput::make('balance_before')->numeric(),
                Forms\Components\TextInput::make('balance_after')->numeric(),
                Forms\Components\Select::make('transaction_type')
                    ->options([
                        'incoming' => 'Incoming',
                        'outgoing' => 'Outgoing',
                    ])->required(),
                Forms\Components\TextInput::make('merchant_name'),
                Forms\Components\TextInput::make('merchant_category_code'),
                Forms\Components\TextInput::make('merchant_id'),
                Forms\Components\TextInput::make('merchant_city'),
                Forms\Components\TextInput::make('merchant_country_code'),
                Forms\Components\TextInput::make('terminal_id'),
                Forms\Components\TextInput::make('status')->required(),
                Forms\Components\TextInput::make('response'),
                Forms\Components\TextInput::make('response_code'),
                Forms\Components\Toggle::make('is_reversal'),
                Forms\Components\Toggle::make('is_declined'),
                Forms\Components\Toggle::make('is_cleared'),
                Forms\Components\Textarea::make('description'),
                Forms\Components\TextInput::make('sub_type'),
                Forms\Components\TextInput::make('masked_card_number'),
                Forms\Components\TextInput::make('original_authorization_id'),
                Forms\Components\Textarea::make('enriched_merchant_data'),
                Forms\Components\TextInput::make('sender_name'),
                Forms\Components\Toggle::make('has_payment_document_files'),
                Forms\Components\Toggle::make('has_payment_notes'),
            ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('User'),
                Tables\Columns\TextColumn::make('transaction_id'),
                Tables\Columns\TextColumn::make('type'),
                Tables\Columns\TextColumn::make('group'),
                Tables\Columns\TextColumn::make('transaction_amount'),
                Tables\Columns\TextColumn::make('transaction_type'),
                Tables\Columns\TextColumn::make('status'),
                Tables\Columns\TextColumn::make('date')->dateTime(),
            ])
            ->filters([
                //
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
            'index' => Pages\ListHistoriques::route('/'),
            'create' => Pages\CreateHistorique::route('/create'),
            'edit' => Pages\EditHistorique::route('/{record}/edit'),
        ];
    }
}
