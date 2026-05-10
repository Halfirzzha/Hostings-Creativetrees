<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MidtransSettingResource\Pages;
use App\Models\MidtransSetting;
use App\Services\MidtransService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class MidtransSettingResource extends Resource
{
    protected static ?string $model = MidtransSetting::class;

    protected static ?string $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationGroup = 'System Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getModelLabel(): string
    {
        return 'Midtrans Setting';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Midtrans Settings';
    }

    public static function form(Form $form): Form
    {
        $paymentOptions = [
            'credit_card'  => 'Kartu Kredit (3DS)',
            'bank_transfer'=> 'Transfer Bank (BCA, BNI, BRI, Mandiri, Permata VA)',
            'bca_klikpay'  => 'BCA KlikPay',
            'bca_klikbca'  => 'KlikBCA',
            'mandiri_echannel' => 'Mandiri Bill Payment',
            'gopay'        => 'GoPay',
            'shopeepay'    => 'ShopeePay',
            'qris'         => 'QRIS',
            'indomaret'    => 'Indomaret',
            'alfamart'     => 'Alfamart',
            'akulaku'      => 'Akulaku (Cicilan)',
            'kredivo'      => 'Kredivo (Cicilan)',
        ];

        return $form->schema([
            Forms\Components\Tabs::make('Midtrans Configuration')
                ->tabs([
                    Forms\Components\Tabs\Tab::make('Umum')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->label('Nama Konfigurasi')
                                ->required()
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-tag')
                                ->default('Primary Midtrans Configuration'),

                            Forms\Components\Select::make('environment')
                                ->label('Environment')
                                ->options([
                                    'sandbox'    => 'Sandbox (Testing)',
                                    'production' => 'Production (Live)',
                                ])
                                ->default('sandbox')
                                ->required()
                                ->prefixIcon('heroicon-o-beaker')
                                ->helperText('Gunakan Sandbox untuk testing. Ganti ke Production setelah go-live.'),

                            Forms\Components\Toggle::make('is_active')
                                ->label('Aktifkan Konfigurasi Ini')
                                ->default(true)
                                ->helperText('Hanya satu konfigurasi yang bisa aktif. Mengaktifkan ini akan menonaktifkan yang lain.'),

                            Forms\Components\Toggle::make('is_3ds')
                                ->label('Wajibkan 3D Secure (3DS)')
                                ->default(true)
                                ->helperText('Wajibkan OTP/autentikasi tambahan untuk kartu kredit.'),

                            Forms\Components\Toggle::make('is_sanitized')
                                ->label('Aktifkan Input Sanitization')
                                ->default(true)
                                ->helperText('Sanitize karakter khusus pada data transaksi sebelum dikirim.'),

                            Forms\Components\TextInput::make('payment_expiry_minutes')
                                ->label('Durasi Window Pembayaran')
                                ->numeric()
                                ->default(1440)
                                ->minValue(15)
                                ->maxValue(43200)
                                ->suffix('menit')
                                ->prefixIcon('heroicon-o-clock')
                                ->helperText('Default 1440 menit (24 jam). Min. 15 menit, maks. 43200 menit (30 hari).'),
                        ])->columns(2),

                    Forms\Components\Tabs\Tab::make('Sandbox Keys')
                        ->icon('heroicon-o-beaker')
                        ->schema([
                            Forms\Components\Placeholder::make('sandbox_info')
                                ->label('')
                                ->content('Kunci Sandbox digunakan untuk environment testing. Diperoleh dari dashboard Midtrans → Sandbox → Settings → Access Keys.')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('sandbox_merchant_id')
                                ->label('Sandbox Merchant ID')
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-building-storefront')
                                ->placeholder('G123456789'),

                            Forms\Components\TextInput::make('sandbox_client_key')
                                ->label('Sandbox Client Key')
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-key')
                                ->placeholder('SB-Mid-client-XXXXXXXX')
                                ->helperText('Digunakan di frontend (Snap.js). Disimpan terenkripsi.'),

                            Forms\Components\TextInput::make('sandbox_server_key')
                                ->label('Sandbox Server Key')
                                ->password()
                                ->revealable()
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-lock-closed')
                                ->placeholder('SB-Mid-server-XXXXXXXX')
                                ->helperText('Digunakan di backend untuk autentikasi API. Disimpan terenkripsi. Jangan pernah expose ke publik.'),
                        ])->columns(1),

                    Forms\Components\Tabs\Tab::make('Production Keys')
                        ->icon('heroicon-o-shield-check')
                        ->schema([
                            Forms\Components\Placeholder::make('prod_info')
                                ->label('')
                                ->content('Kunci Production digunakan untuk transaksi nyata. Diperoleh dari dashboard Midtrans → Production → Settings → Access Keys. Isi dan simpan hanya saat siap go-live.')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('production_merchant_id')
                                ->label('Production Merchant ID')
                                ->maxLength(255)
                                ->prefixIcon('heroicon-o-building-storefront')
                                ->placeholder('G987654321'),

                            Forms\Components\TextInput::make('production_client_key')
                                ->label('Production Client Key')
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-key')
                                ->placeholder('Mid-client-XXXXXXXX')
                                ->helperText('Digunakan di frontend (Snap.js). Disimpan terenkripsi.'),

                            Forms\Components\TextInput::make('production_server_key')
                                ->label('Production Server Key')
                                ->password()
                                ->revealable()
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-lock-closed')
                                ->placeholder('Mid-server-XXXXXXXX')
                                ->helperText('Digunakan di backend. Disimpan terenkripsi. JANGAN pernah expose ke publik atau commit ke repo.'),
                        ])->columns(1),

                    Forms\Components\Tabs\Tab::make('Metode Pembayaran')
                        ->icon('heroicon-o-banknotes')
                        ->schema([
                            Forms\Components\Placeholder::make('payment_info')
                                ->label('')
                                ->content('Pilih metode pembayaran yang tersedia untuk pelanggan. Kosongkan untuk mengaktifkan semua metode yang tersedia di akun Midtrans Anda.')
                                ->columnSpanFull(),

                            Forms\Components\CheckboxList::make('enabled_payments')
                                ->label('Metode Pembayaran yang Diaktifkan')
                                ->options($paymentOptions)
                                ->columns(2)
                                ->gridDirection('row')
                                ->helperText('Centang metode yang ingin ditampilkan ke pelanggan. Kosong = semua metode aktif.')
                                ->columnSpanFull(),
                        ]),

                    Forms\Components\Tabs\Tab::make('Webhook & Redirect')
                        ->icon('heroicon-o-link')
                        ->schema([
                            Forms\Components\Placeholder::make('webhook_info')
                                ->label('')
                                ->content('URL Notifikasi harus dikonfigurasi juga di dashboard Midtrans (Settings → Configuration → Payment Notification URL).')
                                ->columnSpanFull(),

                            Forms\Components\Toggle::make('append_notif_url')
                                ->label('Tambahkan Notification URL ke Payload')
                                ->default(false)
                                ->helperText('Sertakan notification_url pada setiap request transaksi ke Midtrans.')
                                ->columnSpanFull(),

                            Forms\Components\TextInput::make('notification_url')
                                ->label('Notification URL (Webhook)')
                                ->url()
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-bell-alert')
                                ->placeholder('https://yourdomain.com/api/midtrans/webhook')
                                ->helperText('Endpoint yang menerima notifikasi status pembayaran dari Midtrans.'),

                            Forms\Components\TextInput::make('finish_url')
                                ->label('Finish URL (Pembayaran Selesai)')
                                ->url()
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-check-circle')
                                ->placeholder('https://yourdomain.com/payment/finish'),

                            Forms\Components\TextInput::make('unfinish_url')
                                ->label('Unfinish URL (Pembayaran Belum Selesai)')
                                ->url()
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-pause-circle')
                                ->placeholder('https://yourdomain.com/payment/unfinish'),

                            Forms\Components\TextInput::make('error_url')
                                ->label('Error URL (Pembayaran Gagal)')
                                ->url()
                                ->maxLength(512)
                                ->prefixIcon('heroicon-o-x-circle')
                                ->placeholder('https://yourdomain.com/payment/error'),
                        ])->columns(1),
                ])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Konfigurasi')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\BadgeColumn::make('environment')
                    ->label('Environment')
                    ->colors([
                        'warning' => 'sandbox',
                        'success' => 'production',
                    ])
                    ->formatStateUsing(fn (string $state): string => strtoupper($state)),

                Tables\Columns\TextColumn::make('notification_url')
                    ->label('Webhook URL')
                    ->limit(45)
                    ->placeholder('— belum diisi —')
                    ->tooltip(fn (MidtransSetting $record): ?string => $record->notification_url)
                    ->copyable()
                    ->copyMessage('URL disalin'),

                Tables\Columns\TextColumn::make('payment_expiry_minutes')
                    ->label('Expiry')
                    ->formatStateUsing(fn (int $state): string => $state >= 60
                        ? round($state / 60, 1) . ' jam'
                        : $state . ' mnt'
                    )
                    ->alignCenter(),

                Tables\Columns\IconColumn::make('is_3ds')
                    ->label('3DS')
                    ->boolean(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\Action::make('testConnection')
                    ->label('Test')
                    ->icon('heroicon-o-signal')
                    ->color('info')
                    ->action(function (MidtransSetting $record): void {
                        try {
                            $result = app(MidtransService::class)->testConnection();

                            Notification::make()
                                ->title($result['ok']
                                    ? "Midtrans {$record->environment} OK"
                                    : "Midtrans {$record->environment} Gagal"
                                )
                                ->body($result['ok']
                                    ? "HTTP {$result['status']} · Koneksi API valid."
                                    : "HTTP {$result['status']} · Periksa server key / environment."
                                )
                                ->color($result['ok'] ? 'success' : 'danger')
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Test gagal')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                Tables\Actions\EditAction::make()->label(''),
            ])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListMidtransSettings::route('/'),
            'create' => Pages\CreateMidtransSetting::route('/create'),
            'edit'   => Pages\EditMidtransSetting::route('/{record}/edit'),
        ];
    }
}
