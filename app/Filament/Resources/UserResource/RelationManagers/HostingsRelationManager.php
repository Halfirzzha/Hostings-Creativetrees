<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Models\Hosting;
use App\Support\StorageUnit;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class HostingsRelationManager extends RelationManager
{
    protected static string $relationship = 'hostings';

    protected static ?string $title = 'Akun Hosting';

    protected static ?string $icon = 'heroicon-o-server-stack';

    public function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('domain')
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('domain')
                    ->label('Domain')
                    ->weight('bold')
                    ->url(fn (Hosting $record): ?string => $record->access_cpanel)
                    ->openUrlInNewTab(),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->placeholder('—')
                    ->copyable(),

                Tables\Columns\TextColumn::make('hostingPlan.name')
                    ->label('Plan')
                    ->badge()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('disk_usage')
                    ->label('Disk Used')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state)),

                Tables\Columns\TextColumn::make('quota')
                    ->label('Quota')
                    ->formatStateUsing(fn (int|null $state): string => StorageUnit::formatFromMb($state)),

                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => 'active',
                        'gray'    => 'inactive',
                        'danger'  => 'suspended',
                    ]),

                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Kedaluwarsa')
                    ->date('d/m/Y')
                    ->placeholder('—')
                    ->color(fn (Hosting $record): string => $record->isExpired()
                        ? 'danger'
                        : ($record->isExpiringSoon(7) ? 'warning' : 'gray')
                    ),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('openCpanel')
                    ->label('cPanel')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Hosting $record): string => $record->access_cpanel ?? '#')
                    ->openUrlInNewTab()
                    ->visible(fn (Hosting $record): bool => filled($record->access_cpanel)),
            ])
            ->paginated([10, 25]);
    }
}
