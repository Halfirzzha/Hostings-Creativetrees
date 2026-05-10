<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentTransactionResource\Pages;
use App\Models\PaymentTransaction;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentTransactionResource extends Resource
{
    protected static ?string $model = PaymentTransaction::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'Billing & Payments';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')->icon('heroicon-o-hashtag')->sortable(),
                Tables\Columns\TextColumn::make('order.order_number')->label('Order')->icon('heroicon-o-receipt-percent')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('provider')->icon('heroicon-o-building-library')->badge(),
                Tables\Columns\TextColumn::make('payment_type')->icon('heroicon-o-wallet')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('transaction_status')->icon('heroicon-o-check-badge')->badge()->sortable(),
                Tables\Columns\TextColumn::make('gross_amount')->icon('heroicon-o-banknotes')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('settlement_time')->icon('heroicon-o-check-circle')->since()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('transaction_time')->icon('heroicon-o-clock')->since()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->icon('heroicon-o-calendar-days')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('provider')
                    ->options([
                        'midtrans' => 'Midtrans',
                    ]),
                Tables\Filters\SelectFilter::make('transaction_status')
                    ->options([
                        'pending' => 'Pending',
                        'capture' => 'Capture',
                        'settlement' => 'Settlement',
                        'deny' => 'Deny',
                        'cancel' => 'Cancel',
                        'expire' => 'Expire',
                        'failure' => 'Failure',
                        'refund' => 'Refund',
                        'partial_refund' => 'Partial Refund',
                    ]),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentTransactions::route('/'),
        ];
    }
}
