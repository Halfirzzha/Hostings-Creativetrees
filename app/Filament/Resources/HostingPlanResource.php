<?php

namespace App\Filament\Resources;

use App\Filament\Resources\HostingPlanResource\Pages;
use App\Models\HostingPlan;
use App\Support\StorageUnit;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class HostingPlanResource extends Resource
{
    protected static ?string $model = HostingPlan::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Infrastructure';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Tabs::make('Plan Tabs')
                ->tabs([
                    Forms\Components\Tabs\Tab::make('General')
                        ->icon('heroicon-o-cube')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->required()
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (?string $state, callable $set) => $set('name', Str::of((string) $state)->squish()->title()->value())),
                            Forms\Components\TextInput::make('code')
                                ->required()
                                ->unique(ignoreRecord: true)
                                ->maxLength(255)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (?string $state, callable $set) => $set('code', Str::upper(trim((string) $state)))),
                            Forms\Components\TextInput::make('provider_package')
                                ->required()
                                ->maxLength(255),
                            Forms\Components\Select::make('status')
                                ->options([
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                ])
                                ->default('active')
                                ->required(),
                            Forms\Components\Textarea::make('description')
                                ->columnSpanFull(),
                        ])->columns(2),
                    Forms\Components\Tabs\Tab::make('Capacity')
                        ->icon('heroicon-o-chart-bar-square')
                        ->schema([
                            Forms\Components\TextInput::make('cpu_cores')
                                ->numeric()
                                ->minValue(1),
                            Forms\Components\TextInput::make('ram_mb')
                                ->label('RAM')
                                ->placeholder('Contoh: 2 GB, 512 MB, 4096')
                                ->afterStateHydrated(function (int|null $state, callable $set): void {
                                    $set('ram_mb', $state !== null ? StorageUnit::formatFromMb($state) : null);
                                })
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (?string $state, callable $set): void {
                                    if ($state !== null) {
                                        $mb = StorageUnit::parseToMb($state);
                                        $set('ram_mb', $mb !== null ? StorageUnit::formatFromMb($mb) : null);
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state): ?int => StorageUnit::parseToMb($state))
                                ->helperText('Masukkan dengan unit: 2 GB, 512 MB'),
                            Forms\Components\TextInput::make('storage_mb')
                                ->label('Storage')
                                ->placeholder('Contoh: 50 GB, 1 TB, 51200')
                                ->afterStateHydrated(function (int|null $state, callable $set): void {
                                    $set('storage_mb', $state !== null ? StorageUnit::formatFromMb($state) : null);
                                })
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (?string $state, callable $set): void {
                                    if ($state !== null) {
                                        $mb = StorageUnit::parseToMb($state);
                                        $set('storage_mb', $mb !== null ? StorageUnit::formatFromMb($mb) : null);
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state): ?int => StorageUnit::parseToMb($state))
                                ->helperText('Masukkan dengan unit: 50 GB, 1.5 TB'),
                            Forms\Components\TextInput::make('bandwidth_mb')
                                ->label('Bandwidth')
                                ->placeholder('Contoh: 500 GB, 2 TB, 512000')
                                ->afterStateHydrated(function (int|null $state, callable $set): void {
                                    $set('bandwidth_mb', $state !== null ? StorageUnit::formatFromMb($state) : null);
                                })
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (?string $state, callable $set): void {
                                    if ($state !== null) {
                                        $mb = StorageUnit::parseToMb($state);
                                        $set('bandwidth_mb', $mb !== null ? StorageUnit::formatFromMb($mb) : null);
                                    }
                                })
                                ->dehydrateStateUsing(fn (?string $state): ?int => StorageUnit::parseToMb($state))
                                ->helperText('Masukkan dengan unit: 500 GB, 2 TB'),
                            Forms\Components\TextInput::make('monthly_price')
                                ->numeric()
                                ->prefix('IDR'),
                        ])->columns(3),

                    Forms\Components\Tabs\Tab::make('Batas Fitur cPanel')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->schema([
                            Forms\Components\Placeholder::make('feature_info')
                                ->label('')
                                ->content('Batas fitur cPanel sesuai paket WHM. Kosongkan = unlimited.')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('max_addon_domains')
                                ->label('Addon Domains')
                                ->numeric()
                                ->nullable()
                                ->placeholder('Unlimited')
                                ->suffix('domain'),

                            Forms\Components\TextInput::make('max_subdomains')
                                ->label('Subdomains')
                                ->numeric()
                                ->nullable()
                                ->placeholder('Unlimited')
                                ->suffix('subdomain'),

                            Forms\Components\TextInput::make('max_email_accounts')
                                ->label('Email Accounts')
                                ->numeric()
                                ->nullable()
                                ->placeholder('Unlimited')
                                ->suffix('akun'),

                            Forms\Components\TextInput::make('max_databases')
                                ->label('Databases (MySQL)')
                                ->numeric()
                                ->nullable()
                                ->placeholder('Unlimited')
                                ->suffix('database'),

                            Forms\Components\TextInput::make('max_ftp_accounts')
                                ->label('FTP Accounts')
                                ->numeric()
                                ->nullable()
                                ->placeholder('Unlimited')
                                ->suffix('akun'),

                            Forms\Components\TextInput::make('max_inodes')
                                ->label('Max Inodes')
                                ->numeric()
                                ->nullable()
                                ->placeholder('Unlimited')
                                ->helperText('Batas jumlah file dan direktori (inode). Kosong = unlimited.'),
                        ])->columns(3),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->icon('heroicon-o-cube')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->icon('heroicon-o-qr-code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('provider_package')
                    ->icon('heroicon-o-server-stack')
                    ->searchable(),
                Tables\Columns\TextColumn::make('cpu_cores')
                    ->label('CPU')
                    ->icon('heroicon-o-cpu-chip'),
                Tables\Columns\TextColumn::make('ram_mb')
                    ->label('RAM')
                    ->icon('heroicon-o-circle-stack')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state)),
                Tables\Columns\TextColumn::make('storage_mb')
                    ->label('Storage')
                    ->icon('heroicon-o-circle-stack')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('bandwidth_mb')
                    ->label('Bandwidth')
                    ->icon('heroicon-o-arrows-right-left')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state))
                    ->sortable(),
                Tables\Columns\TextColumn::make('monthly_price')
                    ->icon('heroicon-o-banknotes')
                    ->money('IDR')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->icon('heroicon-o-check-badge')
                    ->colors([
                        'success' => 'active',
                        'gray' => 'inactive',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListHostingPlans::route('/'),
            'create' => Pages\CreateHostingPlan::route('/create'),
            'edit' => Pages\EditHostingPlan::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
