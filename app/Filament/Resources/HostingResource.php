<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostingResource\Pages;
use App\Filament\Resources\HostingResource\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\HostingResource\RelationManagers\ProvisioningJobsRelationManager;
use App\Models\Hosting;
use App\Models\HostingPlan;
use App\Models\ProvisioningJob;
use App\Models\User;
use App\Support\StorageUnit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class HostingResource extends Resource
{
    protected static ?string $model = Hosting::class;

    protected static ?string $navigationIcon = 'heroicon-o-server-stack';

    protected static ?string $navigationGroup = 'Infrastructure';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return 'Hosting';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Hostings';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Hosting Tabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('General')
                            ->icon('heroicon-o-server-stack')
                            ->schema([
                                Forms\Components\Select::make('user_id')
                                    ->label('Pemilik / Pelanggan')
                                    ->relationship('user', 'name')
                                    ->getOptionLabelFromRecordUsing(fn (User $record): string =>
                                        "{$record->name} ({$record->email})"
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->nullable()
                                    ->prefixIcon('heroicon-o-user')
                                    ->helperText('Hubungkan akun hosting ini ke pelanggan.')
                                    ->columnSpanFull(),

                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('name', Hosting::normalizeDisplayName($state));
                                    })
                                    ->helperText('Otomatis dirapikan ke format profesional, contoh: Portal - Creative Trees Labs.')
                                    ->prefixIcon('heroicon-o-tag'),
                                Forms\Components\TextInput::make('domain')
                                    ->required()
                                    ->maxLength(255)
                                    ->helperText('Boleh tanpa http/https. Sistem otomatis menyimpan ke format URL valid.')
                                    ->prefixIcon('heroicon-o-globe-alt'),
                                Forms\Components\TextInput::make('access_cpanel')
                                    ->label('cPanel Access URL')
                                    ->required()
                                    ->maxLength(255)
                                    ->helperText('Boleh tanpa http/https. Sistem otomatis menyimpan ke format URL valid.')
                                    ->prefixIcon('heroicon-o-computer-desktop'),
                                Forms\Components\TextInput::make('ip_address')
                                    ->label('IP Address')
                                    ->required()
                                    ->placeholder('192.168.1.1')
                                    ->inputMode('decimal')
                                    ->extraInputAttributes([
                                        'oninput' => "this.value=this.value.replace(/[^0-9.]/g,'');",
                                        'autocomplete' => 'off',
                                        'spellcheck' => 'false',
                                    ])
                                    ->afterStateHydrated(function (?string $state, callable $set): void {
                                        $set('ip_address', Hosting::normalizeIpv4($state));
                                    })
                                    ->live(debounce: 400)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('ip_address', Hosting::normalizeIpv4($state));
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?string => Hosting::normalizeIpv4($state))
                                    ->rule('regex:/^[0-9.]+$/')
                                    ->rule('ipv4')
                                    ->helperText('Otomatis diformat ke IPv4 bertitik, contoh 1.9.2.16811 -> 192.168.1.1. Huruf tidak diperbolehkan.')
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-signal'),
                                Forms\Components\TextInput::make('hosting_provider')
                                    ->required()
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-building-office-2'),
                                Forms\Components\Select::make('whm_server_id')
                                    ->label('WHM Setting')
                                    ->relationship('whmServer', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->prefixIcon('heroicon-o-cog-6-tooth'),
                                Forms\Components\Select::make('hosting_plan_id')
                                    ->label('Hosting Plan')
                                    ->relationship('hostingPlan', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->prefixIcon('heroicon-o-rectangle-stack'),
                                Forms\Components\Select::make('status')
                                    ->options([
                                        'active' => 'Active',
                                        'inactive' => 'Inactive',
                                        'suspended' => 'Suspended',
                                    ])
                                    ->default('active')
                                    ->required(),
                            ])->columns(2),
                        Forms\Components\Tabs\Tab::make('Access')
                            ->icon('heroicon-o-key')
                            ->schema([
                                Forms\Components\TextInput::make('username')
                                    ->required()
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-user'),
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-envelope'),
                                Forms\Components\TextInput::make('password')
                                    ->password()
                                    ->revealable()
                                    ->required()
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-lock-closed')
                                    ->helperText('Password dapat ditampilkan/sembunyikan lewat ikon mata.'),
                            ])->columns(2),
                        Forms\Components\Tabs\Tab::make('Plan & Usage')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                Forms\Components\DateTimePicker::make('setup_date')
                                    ->label('Tanggal Setup')
                                    ->seconds(false)
                                    ->displayFormat('d/m/Y H:i')
                                    ->nullable(),
                                Forms\Components\DatePicker::make('expiry_date')
                                    ->label('Tanggal Kedaluwarsa')
                                    ->nullable(),
                                Forms\Components\TextInput::make('quota')
                                    ->label('Quota')
                                    ->nullable()
                                    ->afterStateHydrated(function (int|string|null $state, callable $set): void {
                                        $set('quota', $state !== null ? StorageUnit::formatFromMb((int) $state) : null);
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        if ($state !== null) {
                                            $mb = StorageUnit::parseToMb($state);
                                            $set('quota', $mb !== null ? StorageUnit::formatFromMb($mb) : null);
                                        }
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?int => StorageUnit::parseToMb($state))
                                    ->prefixIcon('heroicon-o-circle-stack')
                                    ->helperText('Contoh: 50 GB, 1.5 TB, 500 MB. Disimpan otomatis dalam MB.'),
                                Forms\Components\TextInput::make('disk_usage')
                                    ->label('Disk Usage')
                                    ->nullable()
                                    ->afterStateHydrated(function (int|string|null $state, callable $set): void {
                                        $set('disk_usage', $state !== null ? StorageUnit::formatFromMb((int) $state) : null);
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        if ($state !== null) {
                                            $mb = StorageUnit::parseToMb($state);
                                            $set('disk_usage', $mb !== null ? StorageUnit::formatFromMb($mb) : null);
                                        }
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?int => StorageUnit::parseToMb($state))
                                    ->prefixIcon('heroicon-o-circle-stack')
                                    ->helperText('Contoh: 120 GB. Disimpan dalam MB, tampil otomatis human-friendly.'),
                                Forms\Components\TextInput::make('bandwidth_usage')
                                    ->label('Bandwidth Usage')
                                    ->nullable()
                                    ->afterStateHydrated(function (int|string|null $state, callable $set): void {
                                        $set('bandwidth_usage', $state !== null ? StorageUnit::formatFromMb((int) $state) : null);
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        if ($state !== null) {
                                            $mb = StorageUnit::parseToMb($state);
                                            $set('bandwidth_usage', $mb !== null ? StorageUnit::formatFromMb($mb) : null);
                                        }
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?int => StorageUnit::parseToMb($state))
                                    ->prefixIcon('heroicon-o-arrows-right-left')
                                    ->helperText('Contoh: 2 TB, 980 GB. Otomatis tampil human-friendly di tabel.'),
                                Forms\Components\TextInput::make('package')
                                    ->required()
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-cube'),
                                Forms\Components\TextInput::make('themes')
                                    ->required()
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-swatch'),
                            ])->columns(2),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->icon('heroicon-o-tag')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Hosting $record): string => $record->user?->name ?? '—'),

                Tables\Columns\TextColumn::make('domain')
                    ->icon('heroicon-o-globe-alt')
                    ->url(fn (Hosting $record): ?string => static::normalizeUrl($record->domain))
                    ->openUrlInNewTab()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP Address')
                    ->icon('heroicon-o-signal')
                    ->url(fn (Hosting $record): ?string => static::normalizeUrl($record->ip_address))
                    ->openUrlInNewTab()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('access_cpanel')
                    ->label('cPanel Access URL')
                    ->icon('heroicon-o-computer-desktop')
                    ->url(fn (Hosting $record): ?string => static::normalizeUrl($record->access_cpanel))
                    ->openUrlInNewTab()
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('username')
                    ->icon('heroicon-o-user')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->icon('heroicon-o-envelope')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('hosting_provider')
                    ->label('Provider')
                    ->icon('heroicon-o-building-office-2')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('whmServer.name')
                    ->label('WHM Setting')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('hostingPlan.name')
                    ->label('Plan')
                    ->icon('heroicon-o-rectangle-stack')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->icon('heroicon-o-calendar-days')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quota')
                    ->icon('heroicon-o-circle-stack')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('disk_usage')
                    ->label('Disk Usage')
                    ->icon('heroicon-o-circle-stack')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('bandwidth_usage')
                    ->label('Bandwidth Usage')
                    ->icon('heroicon-o-arrows-right-left')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state))
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->icon('heroicon-o-check-badge')
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                        'danger' => 'suspended',
                    ]),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->icon('heroicon-o-trash')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->icon('heroicon-o-clock')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active'    => 'Active',
                        'inactive'  => 'Inactive',
                        'suspended' => 'Suspended',
                    ]),
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Pelanggan')
                    ->relationship('user', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('whm_server_id')
                    ->label('WHM Server')
                    ->relationship('whmServer', 'name'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('openCpanel')
                    ->label('cPanel')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->color('primary')
                    ->url(fn (Hosting $record): string => filled($record->access_cpanel) ? $record->access_cpanel : '#')
                    ->openUrlInNewTab()
                    ->tooltip('Login ke cPanel')
                    ->visible(fn (Hosting $record): bool => filled($record->access_cpanel)),

                Tables\Actions\Action::make('provision')
                    ->label('Provision')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Hosting $record): void {
                        static::enqueueProvisioningAction($record, 'create');
                    }),
                Tables\Actions\Action::make('suspend')
                    ->label('Suspend')
                    ->icon('heroicon-o-pause')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Hosting $record): void {
                        static::enqueueProvisioningAction($record, 'suspend');
                    }),
                Tables\Actions\Action::make('unsuspend')
                    ->label('Unsuspend')
                    ->icon('heroicon-o-play-circle')
                    ->color('info')
                    ->requiresConfirmation()
                    ->action(function (Hosting $record): void {
                        static::enqueueProvisioningAction($record, 'unsuspend');
                    }),
                Tables\Actions\Action::make('terminate')
                    ->label('Terminate')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Hosting $record): void {
                        static::enqueueProvisioningAction($record, 'terminate');
                    }),
                Tables\Actions\Action::make('changePackage')
                    ->label('Change Package')
                    ->icon('heroicon-o-arrow-path-rounded-square')
                    ->color('gray')
                    ->form([
                        Forms\Components\Select::make('hosting_plan_id')
                            ->label('Target Hosting Plan')
                            ->options(fn (): array => HostingPlan::query()->where('status', 'active')->orderBy('name')->pluck('name', 'id')->all())
                            ->required(),
                    ])
                    ->action(function (Hosting $record, array $data): void {
                        $planId = (int) ($data['hosting_plan_id'] ?? 0);

                        if ($planId > 0) {
                            $record->update(['hosting_plan_id' => $planId]);
                        }

                        static::enqueueProvisioningAction($record->fresh(), 'change_package', [
                            'hosting_plan_id' => $planId,
                        ]);
                    }),
                Tables\Actions\Action::make('resetPassword')
                    ->label('Reset Password')
                    ->icon('heroicon-o-key')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (Hosting $record): void {
                        static::enqueueProvisioningAction($record, 'reset_password');
                    }),
                Tables\Actions\Action::make('sync')
                    ->label('Sync')
                    ->icon('heroicon-o-arrow-path')
                    ->color('info')
                    ->action(function (Hosting $record): void {
                        static::enqueueProvisioningAction($record, 'sync');
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ProvisioningJobsRelationManager::class,
            OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHostings::route('/'),
            'create' => Pages\CreateHosting::route('/create'),
            'edit' => Pages\EditHosting::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    protected static function normalizeUrl(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        return "https://{$value}";
    }

    protected static function enqueueProvisioningAction(Hosting $hosting, string $action, array $payload = []): void
    {
        $job = ProvisioningJob::enqueue([
            'hosting_id' => $hosting->id,
            'whm_server_id' => $hosting->whm_server_id,
            'requested_by' => auth()->id(),
            'action' => $action,
            'request_payload' => $payload,
        ]);

        Notification::make()
            ->title("Job {$action} berhasil diantrikan")
            ->body("Job ID #{$job->id} status {$job->status}.")
            ->success()
            ->send();
    }
}
