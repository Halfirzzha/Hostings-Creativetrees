<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentRefundResource\Pages;
use App\Models\PaymentRefund;
use App\Models\PaymentTransaction;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentRefundResource extends Resource
{
    protected static ?string $model = PaymentRefund::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-uturn-left';

    protected static ?string $navigationGroup = 'Billing & Payments';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'Refund';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Daftar Refund';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = PaymentRefund::query()->where('status', 'pending')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Detail Transaksi')
                ->schema([
                    Forms\Components\Select::make('payment_transaction_id')
                        ->label('Transaksi Pembayaran')
                        ->relationship('paymentTransaction', 'id')
                        ->getOptionLabelFromRecordUsing(fn (PaymentTransaction $record): string =>
                            "#{$record->id} · {$record->external_order_id} · {$record->payment_type} · Rp " . number_format((float) $record->gross_amount, 0, ',', '.')
                        )
                        ->searchable()
                        ->preload()
                        ->required()
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('refund_reference')
                        ->label('Referensi Refund')
                        ->placeholder('REF-MIDTRANS-XXXXXX')
                        ->maxLength(255),

                    Forms\Components\TextInput::make('amount')
                        ->label('Jumlah Refund (IDR)')
                        ->numeric()
                        ->prefix('Rp')
                        ->required()
                        ->minValue(0),

                    Forms\Components\TextInput::make('reason')
                        ->label('Alasan Refund')
                        ->placeholder('Permintaan pelanggan / double payment / dll.')
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'pending'   => 'Pending',
                            'processed' => 'Diproses',
                            'rejected'  => 'Ditolak',
                            'failed'    => 'Gagal',
                        ])
                        ->default('pending')
                        ->required(),

                    Forms\Components\DateTimePicker::make('processed_at')
                        ->label('Diproses Pada')
                        ->nullable(),
                ])
                ->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('ID')
                    ->sortable(),

                Tables\Columns\TextColumn::make('paymentTransaction.external_order_id')
                    ->label('Order ID')
                    ->searchable()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('paymentTransaction.payment_type')
                    ->label('Tipe Pembayaran')
                    ->badge()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('refund_reference')
                    ->label('Referensi')
                    ->searchable()
                    ->placeholder('—')
                    ->copyable(),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->sortable()
                    ->alignRight(),

                Tables\Columns\TextColumn::make('reason')
                    ->label('Alasan')
                    ->limit(35)
                    ->placeholder('—')
                    ->tooltip(fn (PaymentRefund $record): ?string => $record->reason),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'processed',
                        'danger'  => ['rejected', 'failed'],
                    ]),

                Tables\Columns\TextColumn::make('processed_at')
                    ->label('Diproses')
                    ->dateTime('d M Y H:i')
                    ->placeholder('—')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'pending'   => 'Pending',
                        'processed' => 'Diproses',
                        'rejected'  => 'Ditolak',
                        'failed'    => 'Gagal',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPaymentRefunds::route('/'),
            'create' => Pages\CreatePaymentRefund::route('/create'),
            'edit'   => Pages\EditPaymentRefund::route('/{record}/edit'),
        ];
    }
}
