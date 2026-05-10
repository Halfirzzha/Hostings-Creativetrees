<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OrderResource\Pages;
use App\Filament\Resources\OrderResource\RelationManagers\PaymentTransactionsRelationManager;
use App\Models\Order;
use App\Services\MidtransService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';

    protected static ?string $navigationGroup = 'Billing & Payments';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function getNavigationBadge(): ?string
    {
        $count = Order::query()->where('status', Order::STATUS_PENDING)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Order')
                ->tabs([
                    Forms\Components\Tabs\Tab::make('General')
                        ->icon('heroicon-o-document-text')
                        ->schema([
                            Forms\Components\TextInput::make('order_number')
                                ->label('Nomor Invoice')
                                ->required()
                                ->maxLength(255)
                                ->disabled(fn (string $operation): bool => $operation === 'edit')
                                ->dehydrated(fn (string $operation): bool => $operation === 'create')
                                ->prefixIcon('heroicon-o-hashtag')
                                ->helperText('Auto-generated. Format: INV-YYYYMMDD-XXXXXX'),

                            Forms\Components\Select::make('user_id')
                                ->label('Pelanggan')
                                ->relationship('user', 'name')
                                ->searchable()
                                ->preload()
                                ->prefixIcon('heroicon-o-user'),

                            Forms\Components\TextInput::make('item_name')
                                ->label('Item / Layanan')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-cube')
                                ->placeholder('Hosting Business Plan - yourdomain.com'),

                            Forms\Components\Select::make('status')
                                ->label('Status Order')
                                ->options([
                                    'draft'              => 'Draft',
                                    'pending'            => 'Pending Pembayaran',
                                    'paid'               => 'Lunas',
                                    'failed'             => 'Gagal',
                                    'expired'            => 'Kedaluwarsa',
                                    'cancelled'          => 'Dibatalkan',
                                    'partially_refunded' => 'Refund Sebagian',
                                    'refunded'           => 'Direfund',
                                ])
                                ->required()
                                ->default('draft')
                                ->prefixIcon('heroicon-o-check-badge'),

                            Forms\Components\DateTimePicker::make('due_at')
                                ->label('Batas Waktu Bayar')
                                ->prefixIcon('heroicon-o-calendar')
                                ->nullable(),

                            Forms\Components\DateTimePicker::make('paid_at')
                                ->label('Waktu Lunas')
                                ->prefixIcon('heroicon-o-check-circle')
                                ->nullable(),
                        ])->columns(2),
                    Forms\Components\Tabs\Tab::make('Amounts')
                        ->icon('heroicon-o-banknotes')
                        ->schema([
                            Forms\Components\TextInput::make('currency')
                                ->required()
                                ->default('IDR')
                                ->maxLength(3)
                                ->prefixIcon('heroicon-o-wallet'),
                            Forms\Components\TextInput::make('subtotal')->numeric()->required()->default(0),
                            Forms\Components\TextInput::make('tax_amount')->numeric()->required()->default(0),
                            Forms\Components\TextInput::make('discount_amount')->numeric()->required()->default(0),
                            Forms\Components\TextInput::make('total_amount')->numeric()->required()->default(0),
                            Forms\Components\Textarea::make('notes')->rows(3)->columnSpanFull(),
                        ])->columns(2),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')->icon('heroicon-o-hashtag')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('Customer')->icon('heroicon-o-user')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('item_name')->icon('heroicon-o-cube')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('currency')->icon('heroicon-o-wallet')->sortable(),
                Tables\Columns\TextColumn::make('total_amount')->icon('heroicon-o-banknotes')->money('IDR')->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->icon('heroicon-o-check-badge')
                    ->colors([
                        'gray' => 'draft',
                        'warning' => 'pending',
                        'success' => 'paid',
                        'danger' => ['failed', 'expired', 'cancelled'],
                        'info' => 'partially_refunded',
                        'secondary' => 'refunded',
                    ])
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_at')->icon('heroicon-o-calendar')->since()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('paid_at')->icon('heroicon-o-check-circle')->since()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->icon('heroicon-o-clock')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'pending' => 'Pending',
                        'paid' => 'Paid',
                        'failed' => 'Failed',
                        'expired' => 'Expired',
                        'cancelled' => 'Cancelled',
                        'partially_refunded' => 'Partially Refunded',
                        'refunded' => 'Refunded',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('syncMidtrans')
                    ->label('Sync Status')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(function (Order $record): void {
                        try {
                            $result = app(MidtransService::class)->syncOrderStatus($record);

                            Notification::make()
                                ->title('Status tersinkron')
                                ->body('Order: ' . strtoupper((string) $result['order_status']) . ' | Midtrans: ' . strtoupper((string) $result['transaction_status']))
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Sync gagal')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Tables\Actions\Action::make('paySandbox')
                    ->label('Pay in Midtrans')
                    ->icon('heroicon-o-credit-card')
                    ->color('success')
                    ->url(fn (Order $record): string => route('midtrans.orders.pay', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Order $record): bool => in_array($record->status, ['draft', 'pending', 'failed', 'expired', 'cancelled'], true)),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [
            PaymentTransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit'   => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
