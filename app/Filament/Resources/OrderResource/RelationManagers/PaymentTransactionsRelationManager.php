<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Models\PaymentTransaction;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentTransactionsRelationManager extends RelationManager
{
    protected static string $relationship = 'paymentTransactions';

    protected static ?string $title = 'Transaksi Pembayaran';

    protected static ?string $icon = 'heroicon-o-credit-card';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('transaction_id')
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('transaction_id')
                    ->label('Transaction ID')
                    ->copyable()
                    ->placeholder('—')
                    ->limit(25),

                Tables\Columns\BadgeColumn::make('provider')
                    ->label('Provider')
                    ->colors(['primary' => 'midtrans']),

                Tables\Columns\TextColumn::make('payment_type')
                    ->label('Metode')
                    ->badge()
                    ->placeholder('—'),

                Tables\Columns\BadgeColumn::make('transaction_status')
                    ->label('Status')
                    ->colors([
                        'gray'    => 'pending',
                        'warning' => 'capture',
                        'success' => 'settlement',
                        'danger'  => ['deny', 'cancel', 'expire', 'failure'],
                        'info'    => ['refund', 'partial_refund'],
                    ]),

                Tables\Columns\BadgeColumn::make('fraud_status')
                    ->label('Fraud')
                    ->colors([
                        'success' => 'accept',
                        'warning' => 'challenge',
                        'danger'  => 'deny',
                    ])
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('gross_amount')
                    ->label('Gross')
                    ->money('IDR')
                    ->alignRight(),

                Tables\Columns\TextColumn::make('settlement_amount')
                    ->label('Settlement')
                    ->money('IDR')
                    ->alignRight(),

                Tables\Columns\TextColumn::make('transaction_time')
                    ->label('Waktu Transaksi')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('settlement_time')
                    ->label('Waktu Settlement')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),
            ])
            ->headerActions([])
            ->actions([])
            ->paginated([10, 25]);
    }
}
