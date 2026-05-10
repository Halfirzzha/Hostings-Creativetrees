<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers\HostingsRelationManager;
use App\Filament\Resources\UserResource\RelationManagers\OrdersRelationManager;
use App\Models\City;
use App\Models\Country;
use App\Models\PostalCode;
use App\Models\State;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Customers';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationBadge(): ?string
    {
        $count = \App\Models\User::query()->where('status', 'active')->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'primary';
    }

    public static function getModelLabel(): string
    {
        return 'User';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Users';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Tabs::make('User Tabs')
                    ->tabs([
                        Forms\Components\Tabs\Tab::make('Identity')
                            ->icon('heroicon-o-identification')
                            ->schema([
                                Forms\Components\FileUpload::make('avatar')
                                    ->label('Foto Profil')
                                    ->avatar()
                                    ->image()
                                    ->imageEditor()
                                    ->imageResizeMode('cover')
                                    ->imageCropAspectRatio('1:1')
                                    ->disk('public')
                                    ->directory('avatars')
                                    ->maxSize(4096)
                                    ->helperText('PNG, JPG, atau WEBP maks. 4 MB.')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('name')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('name', User::normalizeDisplayName($state));
                                    })
                                    ->prefixIcon('heroicon-o-user'),
                                Forms\Components\TextInput::make('username')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('username', Str::lower(trim((string) $state)));
                                    })
                                    ->unique(ignoreRecord: true)
                                    ->helperText('Username wajib huruf kecil (lowercase).')
                                    ->prefixIcon('heroicon-o-at-symbol'),
                                Forms\Components\TextInput::make('email')
                                    ->email()
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set, Get $get): void {
                                        $email = Str::lower(trim((string) $state));
                                        $set('email', $email);

                                        $username = trim((string) ($get('username') ?? ''));
                                        if ($username === '') {
                                            $set('username', User::generateUsernameFromEmail($email));
                                        }
                                    })
                                    ->unique(ignoreRecord: true)
                                    ->prefixIcon('heroicon-o-envelope'),
                                Forms\Components\TextInput::make('number_phone')
                                    ->label('Phone Number')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('number_phone', User::normalizeIndonesianPhone($state));
                                    })
                                    ->helperText('Format profesional otomatis: +62 812 1235 0164')
                                    ->prefixIcon('heroicon-o-device-phone-mobile'),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make('Company & Address')
                            ->icon('heroicon-o-building-office')
                            ->schema([
                                Forms\Components\TextInput::make('company_name')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, callable $set): void {
                                        $set('company_name', Str::upper(trim((string) $state)));
                                    })
                                    ->helperText('Wajib huruf besar (UPPERCASE).')
                                    ->prefixIcon('heroicon-o-building-office-2'),
                                Forms\Components\Select::make('country_id')
                                    ->label('Country')
                                    ->relationship('countryRef', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('state_id', null);
                                        $set('city_id', null);
                                        $set('postal_code_id', null);
                                    })
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(255),
                                    ])
                                    ->createOptionUsing(fn (array $data): int => Country::query()->firstOrCreate([
                                        'name' => Str::title(trim((string) $data['name'])),
                                    ])->id)
                                    ->fillEditOptionActionFormUsing(function (Get $get): array {
                                        $record = Country::query()->find($get('country_id'));

                                        return [
                                            'name' => $record?->name,
                                        ];
                                    })
                                    ->editOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(255),
                                    ])
                                    ->updateOptionUsing(function (array $data, Get $get): void {
                                        Country::query()
                                            ->whereKey($get('country_id'))
                                            ->update(['name' => Str::title(trim((string) $data['name']))]);
                                    })
                                    ->prefixIcon('heroicon-o-globe-alt'),
                                Forms\Components\Select::make('state_id')
                                    ->label('State')
                                    ->options(function (Get $get): array {
                                        $countryId = $get('country_id');

                                        if (! $countryId) {
                                            return [];
                                        }

                                        return State::query()
                                            ->where('country_id', $countryId)
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->disabled(fn (Get $get): bool => blank($get('country_id')))
                                    ->live()
                                    ->afterStateUpdated(function (Set $set): void {
                                        $set('city_id', null);
                                        $set('postal_code_id', null);
                                    })
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(255),
                                    ])
                                    ->createOptionUsing(function (array $data, Get $get): int {
                                        $countryId = (int) $get('country_id');

                                        return State::query()->firstOrCreate([
                                            'country_id' => $countryId,
                                            'name' => Str::title(trim((string) $data['name'])),
                                        ])->id;
                                    })
                                    ->fillEditOptionActionFormUsing(function (Get $get): array {
                                        $record = State::query()->find($get('state_id'));

                                        return [
                                            'name' => $record?->name,
                                        ];
                                    })
                                    ->editOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(255),
                                    ])
                                    ->updateOptionUsing(function (array $data, Get $get): void {
                                        State::query()
                                            ->whereKey($get('state_id'))
                                            ->update(['name' => Str::title(trim((string) $data['name']))]);
                                    })
                                    ->prefixIcon('heroicon-o-map'),
                                Forms\Components\Select::make('city_id')
                                    ->label('City')
                                    ->options(function (Get $get): array {
                                        $stateId = $get('state_id');

                                        if (! $stateId) {
                                            return [];
                                        }

                                        return City::query()
                                            ->where('state_id', $stateId)
                                            ->orderBy('name')
                                            ->pluck('name', 'id')
                                            ->all();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->disabled(fn (Get $get): bool => blank($get('state_id')))
                                    ->live()
                                    ->afterStateUpdated(fn (Set $set) => $set('postal_code_id', null))
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(255),
                                    ])
                                    ->createOptionUsing(function (array $data, Get $get): int {
                                        $stateId = (int) $get('state_id');

                                        return City::query()->firstOrCreate([
                                            'state_id' => $stateId,
                                            'name' => Str::title(trim((string) $data['name'])),
                                        ])->id;
                                    })
                                    ->fillEditOptionActionFormUsing(function (Get $get): array {
                                        $record = City::query()->find($get('city_id'));

                                        return [
                                            'name' => $record?->name,
                                        ];
                                    })
                                    ->editOptionForm([
                                        Forms\Components\TextInput::make('name')->required()->maxLength(255),
                                    ])
                                    ->updateOptionUsing(function (array $data, Get $get): void {
                                        City::query()
                                            ->whereKey($get('city_id'))
                                            ->update(['name' => Str::title(trim((string) $data['name']))]);
                                    })
                                    ->prefixIcon('heroicon-o-map-pin'),
                                Forms\Components\Select::make('postal_code_id')
                                    ->label('Postal Code')
                                    ->options(function (Get $get): array {
                                        $cityId = $get('city_id');

                                        if (! $cityId) {
                                            return [];
                                        }

                                        return PostalCode::query()
                                            ->where('city_id', $cityId)
                                            ->orderBy('code')
                                            ->pluck('code', 'id')
                                            ->all();
                                    })
                                    ->searchable()
                                    ->preload()
                                    ->required()
                                    ->disabled(fn (Get $get): bool => blank($get('city_id')))
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('code')
                                            ->required()
                                            ->maxLength(20)
                                            ->regex('/^[0-9]+$/'),
                                    ])
                                    ->createOptionUsing(function (array $data, Get $get): int {
                                        $cityId = (int) $get('city_id');

                                        return PostalCode::query()->firstOrCreate([
                                            'city_id' => $cityId,
                                            'code' => trim((string) $data['code']),
                                        ])->id;
                                    })
                                    ->fillEditOptionActionFormUsing(function (Get $get): array {
                                        $record = PostalCode::query()->find($get('postal_code_id'));

                                        return [
                                            'code' => $record?->code,
                                        ];
                                    })
                                    ->editOptionForm([
                                        Forms\Components\TextInput::make('code')
                                            ->required()
                                            ->maxLength(20)
                                            ->regex('/^[0-9]+$/'),
                                    ])
                                    ->updateOptionUsing(function (array $data, Get $get): void {
                                        PostalCode::query()
                                            ->whereKey($get('postal_code_id'))
                                            ->update(['code' => trim((string) $data['code'])]);
                                    })
                                    ->prefixIcon('heroicon-o-hashtag'),
                                Forms\Components\Textarea::make('address')
                                    ->rows(3)
                                    ->columnSpanFull(),
                            ])->columns(2),

                        Forms\Components\Tabs\Tab::make('Security & Status')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Forms\Components\TextInput::make('password')
                                    ->password()
                                    ->revealable()
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->confirmed()
                                    ->dehydrated(fn (?string $state): bool => filled($state))
                                    ->maxLength(255)
                                    ->prefixIcon('heroicon-o-lock-closed'),
                                Forms\Components\TextInput::make('password_confirmation')
                                    ->password()
                                    ->revealable()
                                    ->required(fn (string $operation): bool => $operation === 'create')
                                    ->dehydrated(false)
                                    ->maxLength(255)
                                    ->label('Confirm Password')
                                    ->prefixIcon('heroicon-o-lock-closed'),
                                Forms\Components\Select::make('status')
                                    ->options([
                                        'active' => 'Active',
                                        'inactive' => 'Inactive',
                                        'pending' => 'Pending',
                                        'suspended' => 'Suspended',
                                    ])
                                    ->default('active')
                                    ->required(),
                                Forms\Components\DateTimePicker::make('email_verified_at')
                                    ->label('Email Verified At'),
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
                    ->icon('heroicon-o-user')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('username')
                    ->icon('heroicon-o-at-symbol')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->icon('heroicon-o-envelope')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('number_phone')
                    ->label('Phone')
                    ->icon('heroicon-o-device-phone-mobile')
                    ->searchable(),
                Tables\Columns\TextColumn::make('company_name')
                    ->label('Company')
                    ->icon('heroicon-o-building-office-2')
                    ->searchable(),
                Tables\Columns\TextColumn::make('countryRef.name')
                    ->label('Country')
                    ->icon('heroicon-o-globe-alt')
                    ->sortable(),
                Tables\Columns\TextColumn::make('stateRef.name')
                    ->label('State')
                    ->icon('heroicon-o-map')
                    ->sortable(),
                Tables\Columns\TextColumn::make('cityRef.name')
                    ->label('City')
                    ->icon('heroicon-o-map-pin')
                    ->sortable(),
                Tables\Columns\TextColumn::make('postalCodeRef.code')
                    ->label('Postal Code')
                    ->icon('heroicon-o-hashtag')
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->icon('heroicon-o-shield-check')
                    ->colors([
                        'success' => 'active',
                        'warning' => 'pending',
                        'gray' => 'inactive',
                        'danger' => 'suspended',
                    ])
                    ->sortable(),
                Tables\Columns\IconColumn::make('email_verified_at')
                    ->label('Verified')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->email_verified_at !== null),
                Tables\Columns\TextColumn::make('created_at')
                    ->icon('heroicon-o-clock')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->icon('heroicon-o-trash')
                    ->since()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'pending' => 'Pending',
                        'suspended' => 'Suspended',
                    ]),
                Tables\Filters\TernaryFilter::make('email_verified_at')
                    ->label('Email Verified')
                    ->nullable(),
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
        return [
            HostingsRelationManager::class,
            OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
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
