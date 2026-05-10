<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PaymentWebhookLogResource\Pages;
use App\Models\PaymentWebhookLog;
use App\Services\MidtransWebhookProcessor;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PaymentWebhookLogResource extends Resource
{
    protected static ?string $model = PaymentWebhookLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-signal';

    protected static ?string $navigationGroup = 'Billing & Payments';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $count = \App\Models\PaymentWebhookLog::query()->where('processing_status', 'failed')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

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
                Tables\Columns\TextColumn::make('provider')->icon('heroicon-o-building-library')->badge(),
                Tables\Columns\TextColumn::make('event_type')->icon('heroicon-o-bolt')->badge()->sortable(),
                Tables\Columns\TextColumn::make('provider_reference')->icon('heroicon-o-finger-print')->searchable()->toggleable(),
                Tables\Columns\IconColumn::make('is_signature_valid')->label('Signature')->boolean(),
                Tables\Columns\BadgeColumn::make('processing_status')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'processed',
                        'danger' => 'failed',
                    ])
                    ->sortable(),
                Tables\Columns\TextColumn::make('error_message')->icon('heroicon-o-exclamation-triangle')->limit(40)->toggleable(),
                Tables\Columns\TextColumn::make('processed_at')->icon('heroicon-o-check-circle')->since()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->icon('heroicon-o-clock')->since()->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('processing_status')
                    ->options([
                        'pending' => 'Pending',
                        'processed' => 'Processed',
                        'failed' => 'Failed',
                    ]),
                Tables\Filters\TernaryFilter::make('is_signature_valid')
                    ->label('Signature Valid')
                    ->nullable(),
            ])
            ->actions([
                Tables\Actions\Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (PaymentWebhookLog $record): bool => $record->processing_status === 'failed')
                    ->requiresConfirmation()
                    ->action(function (PaymentWebhookLog $record): void {
                        $result = app(MidtransWebhookProcessor::class)->process(
                            (array) ($record->payload ?? []),
                            (array) ($record->headers ?? [])
                        );

                        $notification = Notification::make()
                            ->title('Retry webhook: ' . strtoupper($result['message']));

                        if ($result['ok']) {
                            $notification->success();
                        } else {
                            $notification->danger();
                        }

                        $notification->send();
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPaymentWebhookLogs::route('/'),
        ];
    }
}
