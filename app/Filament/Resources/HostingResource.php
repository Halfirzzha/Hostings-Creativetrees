<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostingResource\Pages;
use App\Models\Hosting;
use Filament\Forms;
use Filament\Forms\Form;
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

    protected static ?int $navigationSort = 10;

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
                                Forms\Components\TimePicker::make('setup_date')
                                    ->seconds(false)
                                    ->required(),
                                Forms\Components\DatePicker::make('expiry_date')
                                    ->required(),
                                Forms\Components\TextInput::make('quota')
                                    ->required()
                                    ->maxLength(255)
                                    ->afterStateHydrated(function (?string $state, callable $set): void {
                                        $set('quota', static::formatUsageWithUnit($state));
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('quota', static::formatUsageWithUnit($state));
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?string => static::parseUsageToBaseValue($state))
                                    ->prefixIcon('heroicon-o-circle-stack'),
                                Forms\Components\TextInput::make('disk_usage')
                                    ->required()
                                    ->maxLength(255)
                                    ->afterStateHydrated(function (?string $state, callable $set): void {
                                        $set('disk_usage', static::formatUsageWithUnit($state));
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('disk_usage', static::formatUsageWithUnit($state));
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?string => static::parseUsageToBaseValue($state))
                                    ->prefixIcon('heroicon-o-circle-stack'),
                                Forms\Components\TextInput::make('bandwidth_usage')
                                    ->required()
                                    ->maxLength(255)
                                    ->afterStateHydrated(function (?string $state, callable $set): void {
                                        $set('bandwidth_usage', static::formatUsageWithUnit($state));
                                    })
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('bandwidth_usage', static::formatUsageWithUnit($state));
                                    })
                                    ->dehydrateStateUsing(fn (?string $state): ?string => static::parseUsageToBaseValue($state))
                                    ->prefixIcon('heroicon-o-arrows-right-left'),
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
                    ->sortable(),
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
                Tables\Columns\TextColumn::make('expiry_date')
                    ->icon('heroicon-o-calendar-days')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('quota')
                    ->icon('heroicon-o-circle-stack')
                    ->formatStateUsing(fn (?string $state): ?string => static::formatUsageWithUnit($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('disk_usage')
                    ->label('Disk Usage')
                    ->icon('heroicon-o-circle-stack')
                    ->formatStateUsing(fn (?string $state): ?string => static::formatUsageWithUnit($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('bandwidth_usage')
                    ->label('Bandwidth Usage')
                    ->icon('heroicon-o-arrows-right-left')
                    ->formatStateUsing(fn (?string $state): ?string => static::formatUsageWithUnit($state))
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
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'suspended' => 'Suspended',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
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
        return [];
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

    protected static function normalizeThousandsInput(?string $value): ?string
    {
        $digitsOnly = preg_replace('/\D+/', '', (string) $value);

        if ($digitsOnly === '') {
            return null;
        }

        return ltrim($digitsOnly, '0') === '' ? '0' : ltrim($digitsOnly, '0');
    }

    protected static function parseUsageToBaseValue(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return null;
        }

        $upper = strtoupper($value);
        $numericPart = preg_replace('/[^0-9.,]+/', '', $upper) ?? '';

        $lastDot = strrpos($numericPart, '.');
        $lastComma = strrpos($numericPart, ',');
        $decimalSeparator = null;

        if ($lastDot !== false || $lastComma !== false) {
            if ($lastDot === false) {
                $decimalSeparator = ',';
            } elseif ($lastComma === false) {
                $decimalSeparator = '.';
            } else {
                $decimalSeparator = $lastDot > $lastComma ? '.' : ',';
            }
        }

        if ($decimalSeparator !== null) {
            $thousandSeparator = $decimalSeparator === '.' ? ',' : '.';
            $numericPart = str_replace($thousandSeparator, '', $numericPart);
            $numericPart = str_replace($decimalSeparator, '.', $numericPart);
        }

        if ($numericPart === '' || ! is_numeric($numericPart)) {
            return static::normalizeThousandsInput($value);
        }

        $number = (float) $numericPart;
        $multiplier = 1;

        if (str_contains($upper, 'GB')) {
            $multiplier = 1000;
        } elseif (str_contains($upper, 'KB')) {
            $multiplier = 0.001;
        }

        $baseValue = (int) round($number * $multiplier);

        return (string) max(0, $baseValue);
    }

    protected static function formatUsageWithUnit(?string $value): ?string
    {
        $normalized = static::parseUsageToBaseValue($value);

        if ($normalized === null) {
            return null;
        }

        $amount = (int) $normalized;

        if ($amount >= 1000) {
            $gbValue = number_format($amount / 1000, 2, '.', '');
            $gbValue = rtrim(rtrim($gbValue, '0'), '.');

            return $gbValue . ' GB';
        }

        if ($amount >= 100) {
            return number_format($amount, 0, ',', '.') . ' MB';
        }

        return number_format($amount, 0, ',', '.') . ' KB';
    }
}
