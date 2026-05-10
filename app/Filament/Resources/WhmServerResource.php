<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WhmServerResource\Pages;
use App\Models\WhmServer;
use App\Services\WhmApiService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WhmServerResource extends Resource
{
    protected static ?string $model = WhmServer::class;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'Infrastructure';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return 'WHM Server';
    }

    public static function getPluralModelLabel(): string
    {
        return 'WHM Servers';
    }

    public static function getNavigationBadge(): ?string
    {
        $count = WhmServer::query()->where('status', 'active')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('WHM Server')
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Server Info')
                        ->icon('heroicon-o-server-stack')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->label('Nama Server')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-server-stack')
                                ->placeholder('Primary WHM Server'),

                            Forms\Components\TextInput::make('server_location')
                                ->label('Lokasi / Datacenter')
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-map-pin')
                                ->placeholder('Jakarta, ID')
                                ->helperText('Contoh: Jakarta ID, Singapore SG, Batam ID'),

                            Forms\Components\Toggle::make('is_primary')
                                ->label('Server Utama (Primary)')
                                ->helperText('Hanya satu server dapat dijadikan primary. Provisioning otomatis menggunakan server ini.')
                                ->default(false),

                            Forms\Components\TextInput::make('max_accounts')
                                ->label('Kapasitas Maksimum Akun')
                                ->numeric()
                                ->minValue(1)
                                ->prefixIcon('heroicon-o-users')
                                ->suffix('akun')
                                ->placeholder('Kosongkan = tidak dibatasi')
                                ->helperText('Batas akun hosting pada server ini.'),

                            Forms\Components\Select::make('status')
                                ->label('Status Server')
                                ->options([
                                    'active'      => 'Active',
                                    'inactive'    => 'Inactive',
                                    'maintenance' => 'Maintenance',
                                ])
                                ->default('active')
                                ->required()
                                ->prefixIcon('heroicon-o-signal'),

                            Forms\Components\Textarea::make('notes')
                                ->label('Catatan')
                                ->rows(3)
                                ->placeholder('Catatan internal tentang server ini...')
                                ->columnSpanFull(),
                        ])->columns(2),

                    Forms\Components\Tabs\Tab::make('Koneksi API')
                        ->icon('heroicon-o-globe-alt')
                        ->schema([
                            Forms\Components\TextInput::make('host')
                                ->label('WHM Hostname / IP')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-globe-alt')
                                ->placeholder('whm.yourdomain.com atau 192.168.1.1')
                                ->helperText('Tanpa http:// atau https://. Sistem otomatis menambahkan scheme sesuai SSL setting.'),

                            Forms\Components\TextInput::make('port')
                                ->label('Port WHM')
                                ->numeric()
                                ->required()
                                ->default(2087)
                                ->minValue(1)
                                ->maxValue(65535)
                                ->prefixIcon('heroicon-o-signal')
                                ->helperText('Default: 2087 (SSL) atau 2086 (non-SSL).'),

                            Forms\Components\TextInput::make('username')
                                ->label('Username WHM')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-user')
                                ->placeholder('root atau reseller_username'),

                            Forms\Components\TextInput::make('api_token')
                                ->label('WHM API Token')
                                ->password()
                                ->revealable()
                                ->required()
                                ->maxLength(4096)
                                ->prefixIcon('heroicon-o-key')
                                ->helperText('Buat token di WHM → Development → API Tokens. Disimpan terenkripsi.'),

                            Forms\Components\Toggle::make('use_ssl')
                                ->label('Gunakan SSL (HTTPS)')
                                ->default(true)
                                ->helperText('Aktifkan untuk koneksi WHM menggunakan HTTPS.'),

                            Forms\Components\Toggle::make('verify_tls')
                                ->label('Verifikasi TLS Certificate')
                                ->default(true)
                                ->helperText('Nonaktifkan hanya jika server menggunakan self-signed certificate.'),
                        ])->columns(2),

                    Forms\Components\Tabs\Tab::make('DNS & Defaults')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->schema([
                            Forms\Components\TextInput::make('default_nameserver')
                                ->label('Nameserver 1')
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-globe-alt')
                                ->placeholder('ns1.yourdomain.com'),

                            Forms\Components\TextInput::make('nameserver_2')
                                ->label('Nameserver 2')
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-globe-alt')
                                ->placeholder('ns2.yourdomain.com'),

                            Forms\Components\TextInput::make('default_owner')
                                ->label('Default Owner (Reseller)')
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-user-circle')
                                ->placeholder('root')
                                ->helperText('Username reseller WHM yang akan memiliki akun baru.'),
                        ])->columns(2),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('is_primary')
                    ->label('Primary')
                    ->boolean()
                    ->trueIcon('heroicon-s-star')
                    ->falseIcon('heroicon-o-star')
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->tooltip(fn (WhmServer $record): string => $record->is_primary ? 'Server Utama' : 'Bukan Primary'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Server')
                    ->searchable()
                    ->sortable()
                    ->description(fn (WhmServer $record): string => $record->server_location ?? ''),

                Tables\Columns\TextColumn::make('host')
                    ->label('Host : Port')
                    ->formatStateUsing(fn (WhmServer $record): string => $record->host . ':' . $record->port)
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Host disalin')
                    ->description(fn (WhmServer $record): string => ($record->use_ssl ? 'HTTPS' : 'HTTP') . ' · ' . ($record->verify_tls ? 'TLS Verified' : 'TLS Skip')),

                Tables\Columns\TextColumn::make('hostings_count')
                    ->label('Hosting')
                    ->counts('hostings')
                    ->badge()
                    ->color('primary')
                    ->suffix(' akun'),

                Tables\Columns\BadgeColumn::make('last_ping_status')
                    ->label('Ping')
                    ->colors([
                        'gray'    => 'unknown',
                        'success' => 'ok',
                        'danger'  => 'fail',
                    ])
                    ->formatStateUsing(fn (string $state): string => strtoupper($state))
                    ->description(fn (WhmServer $record): string => $record->last_ping_at
                        ? $record->last_ping_at->diffForHumans()
                        : 'Belum pernah di-test'
                    ),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'gray'    => 'inactive',
                        'warning' => 'maintenance',
                    ]),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('is_primary', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active'      => 'Active',
                        'inactive'    => 'Inactive',
                        'maintenance' => 'Maintenance',
                    ]),
                Tables\Filters\SelectFilter::make('last_ping_status')
                    ->label('Ping Status')
                    ->options([
                        'ok'      => 'OK',
                        'fail'    => 'Fail',
                        'unknown' => 'Unknown',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('testConnection')
                    ->label('Test Ping')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (WhmServer $record): void {
                        try {
                            $result = app(WhmApiService::class)->testConnection($record);
                            $detail = data_get($result, 'data.version', '');

                            $record->recordPing($result['ok'], (string) $detail);

                            Notification::make()
                                ->title($result['ok'] ? 'Koneksi WHM berhasil' : 'Koneksi WHM gagal')
                                ->body($result['ok']
                                    ? "HTTP {$result['status']} · WHM Version: {$detail}"
                                    : "HTTP {$result['status']} · Periksa host/port/token/TLS."
                                )
                                ->color($result['ok'] ? 'success' : 'danger')
                                ->send();
                        } catch (\Throwable $e) {
                            $record->recordPing(false, $e->getMessage());

                            Notification::make()
                                ->title('Test koneksi exception')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\Action::make('setPrimary')
                    ->label('Set Primary')
                    ->icon('heroicon-o-star')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Jadikan Server Utama?')
                    ->modalDescription('Server ini akan dijadikan primary untuk provisioning otomatis. Server primary sebelumnya akan dilepas.')
                    ->action(function (WhmServer $record): void {
                        $record->is_primary = true;
                        $record->save();

                        Notification::make()
                            ->title("{$record->name} dijadikan server primary.")
                            ->success()
                            ->send();
                    })
                    ->visible(fn (WhmServer $record): bool => ! $record->is_primary && $record->status === 'active'),

                Tables\Actions\EditAction::make()->label(''),
                Tables\Actions\DeleteAction::make()->label(''),
                Tables\Actions\RestoreAction::make()->label(''),
                Tables\Actions\ForceDeleteAction::make()->label(''),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListWhmServers::route('/'),
            'create' => Pages\CreateWhmServer::route('/create'),
            'edit'   => Pages\EditWhmServer::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
