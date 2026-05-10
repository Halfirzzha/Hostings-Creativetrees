<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProvisioningJobResource\Pages;
use App\Jobs\ProcessProvisioningJob;
use App\Models\Hosting;
use App\Models\ProvisioningJob;
use App\Models\WhmServer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class ProvisioningJobResource extends Resource
{
    protected static ?string $model = ProvisioningJob::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-path-rounded-square';

    protected static ?string $navigationGroup = 'Automation';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = ProvisioningJob::query()->whereIn('status', ['queued', 'running'])->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return ProvisioningJob::query()->where('status', 'running')->exists() ? 'warning' : 'info';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('Provisioning Job')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Main')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([
                                Forms\Components\Select::make('hosting_id')
                                    ->label('Hosting Service')
                                    ->options(fn (): array => Hosting::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable()
                                    ->required(),
                                Forms\Components\Select::make('whm_server_id')
                                    ->label('WHM Setting')
                                    ->options(fn (): array => WhmServer::query()->orderBy('name')->pluck('name', 'id')->all())
                                    ->searchable(),
                                Forms\Components\Select::make('action')
                                    ->options([
                                        'create' => 'Create Account',
                                        'suspend' => 'Suspend',
                                        'unsuspend' => 'Unsuspend',
                                        'terminate' => 'Terminate',
                                        'change_package' => 'Change Package',
                                        'reset_password' => 'Reset Password',
                                        'sync' => 'Sync Data',
                                    ])
                                    ->required(),
                                Forms\Components\Select::make('status')
                                    ->options([
                                        'queued' => 'Queued',
                                        'running' => 'Running',
                                        'success' => 'Success',
                                        'failed' => 'Failed',
                                        'cancelled' => 'Cancelled',
                                    ])
                                    ->default('queued')
                                    ->required(),
                                Forms\Components\TextInput::make('idempotency_key')
                                    ->required()
                                    ->default(fn (): string => (string) Str::uuid()),
                                Forms\Components\TextInput::make('attempt')
                                    ->numeric()
                                    ->default(0),
                            ])->columns(2),
                        Forms\Components\Tabs\Tab::make('Payloads')
                            ->icon('heroicon-o-code-bracket-square')
                            ->schema([
                                Forms\Components\Textarea::make('request_payload')
                                    ->rows(7)
                                    ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : (string) $state)
                                    ->dehydrateStateUsing(fn (?string $state): ?array => blank($state) ? null : json_decode((string) $state, true))
                                    ->helperText('JSON payload request ke WHM API.'),
                                Forms\Components\Textarea::make('response_payload')
                                    ->rows(7)
                                    ->formatStateUsing(fn ($state): string => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT) : (string) $state)
                                    ->dehydrateStateUsing(fn (?string $state): ?array => blank($state) ? null : json_decode((string) $state, true))
                                    ->helperText('JSON response dari WHM API.'),
                                Forms\Components\Textarea::make('error_message')
                                    ->rows(4),
                            ])->columns(1),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->icon('heroicon-o-hashtag')
                    ->sortable(),
                Tables\Columns\TextColumn::make('hosting.name')
                    ->label('Hosting')
                    ->icon('heroicon-o-server-stack')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('whmServer.name')
                    ->label('WHM Setting')
                    ->icon('heroicon-o-cog-6-tooth')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('action')
                    ->icon('heroicon-o-wrench-screwdriver')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\BadgeColumn::make('status')
                    ->icon('heroicon-o-bolt')
                    ->colors([
                        'gray' => 'queued',
                        'warning' => 'running',
                        'success' => 'success',
                        'danger' => 'failed',
                        'secondary' => 'cancelled',
                    ]),
                Tables\Columns\TextColumn::make('attempt')
                    ->icon('heroicon-o-arrow-path'),
                Tables\Columns\TextColumn::make('started_at')
                    ->icon('heroicon-o-play-circle')
                    ->dateTime()
                    ->since()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('finished_at')
                    ->icon('heroicon-o-check-circle')
                    ->dateTime()
                    ->since()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->icon('heroicon-o-clock')
                    ->dateTime()
                    ->since()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('action')
                    ->options([
                        'create' => 'Create Account',
                        'suspend' => 'Suspend',
                        'unsuspend' => 'Unsuspend',
                        'terminate' => 'Terminate',
                        'change_package' => 'Change Package',
                        'reset_password' => 'Reset Password',
                        'sync' => 'Sync Data',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'queued' => 'Queued',
                        'running' => 'Running',
                        'success' => 'Success',
                        'failed' => 'Failed',
                        'cancelled' => 'Cancelled',
                    ]),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Retry Provisioning Job?')
                    ->modalDescription('Job akan di-reset ke antrian dan diproses ulang. Pastikan server WHM aktif dan dapat diakses.')
                    ->action(function (ProvisioningJob $record): void {
                        $record->forceFill([
                            'status'        => 'queued',
                            'error_message' => null,
                            'finished_at'   => null,
                        ])->save();

                        ProcessProvisioningJob::dispatch($record->id);

                        Notification::make()
                            ->title("Job #{$record->id} berhasil di-retry")
                            ->body("Action: {$record->action} | Hosting ID: {$record->hosting_id}")
                            ->success()
                            ->send();
                    })
                    ->visible(fn (ProvisioningJob $record): bool => $record->status === 'failed'),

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
            'index' => Pages\ListProvisioningJobs::route('/'),
            'create' => Pages\CreateProvisioningJob::route('/create'),
            'edit' => Pages\EditProvisioningJob::route('/{record}/edit'),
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
