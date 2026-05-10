<?php

namespace App\Filament\Resources\HostingResource\RelationManagers;

use App\Jobs\ProcessProvisioningJob;
use App\Models\ProvisioningJob;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ProvisioningJobsRelationManager extends RelationManager
{
    protected static string $relationship = 'provisioningJobs';

    protected static ?string $title = 'Riwayat Provisioning';

    protected static ?string $icon = 'heroicon-o-arrow-path-rounded-square';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('action')
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('action')
                    ->label('Aksi')
                    ->colors([
                        'success' => 'create',
                        'warning' => ['suspend', 'terminate'],
                        'info'    => ['unsuspend', 'change_package', 'reset_password', 'sync'],
                    ]),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'gray'    => 'queued',
                        'warning' => 'running',
                        'success' => 'success',
                        'danger'  => 'failed',
                        'info'    => 'cancelled',
                    ]),

                Tables\Columns\TextColumn::make('attempt')
                    ->label('Coba')
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('error_message')
                    ->label('Error')
                    ->limit(50)
                    ->placeholder('—')
                    ->tooltip(fn (ProvisioningJob $record): ?string => $record->error_message),

                Tables\Columns\TextColumn::make('started_at')
                    ->label('Mulai')
                    ->since()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('finished_at')
                    ->label('Selesai')
                    ->since()
                    ->placeholder('—'),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->action(function (ProvisioningJob $record): void {
                        $record->forceFill([
                            'status'        => 'queued',
                            'error_message' => null,
                            'finished_at'   => null,
                        ])->save();

                        ProcessProvisioningJob::dispatch($record->id);

                        Notification::make()
                            ->title("Job #{$record->id} berhasil di-retry")
                            ->success()
                            ->send();
                    })
                    ->visible(fn (ProvisioningJob $record): bool => $record->status === 'failed'),
            ])
            ->paginated([10, 25])
            ->poll('15s');
    }
}
