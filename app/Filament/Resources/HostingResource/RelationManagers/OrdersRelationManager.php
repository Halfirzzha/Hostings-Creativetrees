<?php

namespace App\Filament\Resources\HostingResource\RelationManagers;

use App\Models\Order;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Riwayat Order / Invoice';

    protected static ?string $icon = 'heroicon-o-receipt-percent';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('No. Invoice')
                    ->weight('bold')
                    ->color('primary')
                    ->copyable(),

                Tables\Columns\TextColumn::make('item_name')
                    ->label('Item')
                    ->limit(30),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->money('IDR')
                    ->alignRight(),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'gray'    => 'draft',
                        'warning' => 'pending',
                        'success' => 'paid',
                        'danger'  => ['failed', 'expired', 'cancelled'],
                        'info'    => ['refunded', 'partially_refunded'],
                    ]),

                Tables\Columns\TextColumn::make('due_at')
                    ->label('Jatuh Tempo')
                    ->date('d/m/Y')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('paid_at')
                    ->label('Lunas')
                    ->since()
                    ->placeholder('Belum lunas'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since(),
            ])
            ->headerActions([])
            ->actions([])
            ->paginated([10, 25]);
    }
}
