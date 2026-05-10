<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TelegramAlertSettingResource\Pages;
use App\Models\TelegramAlertSetting;
use App\Services\TelegramAlertService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class TelegramAlertSettingResource extends Resource
{
    protected static ?string $model = TelegramAlertSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?string $navigationGroup = 'System Settings';

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'Telegram Alert';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Telegram Alerts';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Telegram Alert Settings')
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Connection')
                        ->icon('heroicon-o-link')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-tag'),
                            Forms\Components\Toggle::make('is_active')
                                ->default(true),
                            Forms\Components\TextInput::make('bot_token')
                                ->password()
                                ->revealable()
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-key'),
                            Forms\Components\TextInput::make('chat_id')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-hashtag')
                                ->helperText('Contoh: -1001234567890 untuk group/channel.'),
                        ])->columns(2),
                    Forms\Components\Tabs\Tab::make('Events')
                        ->icon('heroicon-o-bell-alert')
                        ->schema([
                            Forms\Components\Toggle::make('alert_on_webhook_failed')
                                ->default(true)
                                ->label('Alert saat webhook failed'),
                            Forms\Components\Toggle::make('alert_on_provisioning_failed')
                                ->default(true)
                                ->label('Alert saat provisioning failed'),
                            Forms\Components\Toggle::make('alert_on_go_live_check_failed')
                                ->default(true)
                                ->label('Alert saat go-live check failed'),
                        ])->columns(1),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->icon('heroicon-o-tag')->searchable()->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label('Active')->boolean(),
                Tables\Columns\TextColumn::make('chat_id')->icon('heroicon-o-hashtag')->searchable(),
                Tables\Columns\IconColumn::make('alert_on_webhook_failed')->label('Webhook')->boolean(),
                Tables\Columns\IconColumn::make('alert_on_provisioning_failed')->label('Provisioning')->boolean(),
                Tables\Columns\IconColumn::make('alert_on_go_live_check_failed')->label('Go-Live')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->icon('heroicon-o-clock')->since()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('testTelegram')
                    ->label('Test Alert')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('info')
                    ->action(function (): void {
                        $ok = app(TelegramAlertService::class)->send(
                            'Test alert berhasil dari Portal Hosting.',
                            'SYSTEM TEST'
                        );

                        Notification::make()
                            ->title($ok ? 'Telegram alert terkirim' : 'Telegram alert gagal')
                            ->color($ok ? 'success' : 'danger')
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTelegramAlertSettings::route('/'),
            'create' => Pages\CreateTelegramAlertSetting::route('/create'),
            'edit' => Pages\EditTelegramAlertSetting::route('/{record}/edit'),
        ];
    }
}
