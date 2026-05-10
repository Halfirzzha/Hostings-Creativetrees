<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ProvisioningJobResource;
use App\Models\ProvisioningJob;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class ProvisioningActivityWidget extends BaseWidget
{
    protected static ?string $heading = 'Aktivitas Provisioning Terbaru';

    protected static ?int $sort = 6;

    protected int | string | array $columnSpan = 1;

    public function table(Table $table): Table
    {
        return $table
            ->query(
                ProvisioningJob::query()->with(['hosting', 'whmServer'])->latest()->limit(8)
            )
            ->columns([
                Tables\Columns\TextColumn::make('hosting.domain')
                    ->label('Domain')
                    ->placeholder('—')
                    ->limit(22)
                    ->url(fn (ProvisioningJob $record): string => $record->hosting_id
                        ? ProvisioningJobResource::getUrl('edit', ['record' => $record])
                        : '#'
                    ),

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

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->since(),
            ])
            ->paginated(false);
    }
}
