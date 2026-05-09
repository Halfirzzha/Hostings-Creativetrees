<?php

namespace App\Filament\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\TextInput;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Models\Contracts\FilamentUser;
use Filament\Notifications\Notification;
use Filament\Pages\Auth\Login;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TreesLogin extends Login
{
    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('login')
            ->label('Username / Email')
            ->required()
            ->maxLength(255)
            ->autofocus()
            ->autocomplete('username')
            ->extraInputAttributes(['tabindex' => 1]);
    }

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title(__('filament-panels::pages/auth/login.notifications.throttled.title', [
                    'seconds' => $exception->secondsUntilAvailable,
                    'minutes' => $exception->minutesUntilAvailable,
                ]))
                ->danger()
                ->send();

            return null;
        }

        $data = $this->form->getState();
        $login = Str::lower(trim((string) ($data['login'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $remember = (bool) ($data['remember'] ?? false);

        $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;

        $attempted = Filament::auth()->attempt([
            $isEmail ? 'email' : 'username' => $login,
            'password' => $password,
        ], $remember);

        if (! $attempted && ! $isEmail) {
            $attempted = Filament::auth()->attempt([
                'email' => $login,
                'password' => $password,
            ], $remember);
        }

        if (! $attempted) {
            $this->throwFailureValidationException();
        }

        $user = Filament::auth()->user();

        if (
            ($user instanceof FilamentUser) &&
            (! $user->canAccessPanel(Filament::getCurrentPanel()))
        ) {
            Filament::auth()->logout();

            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.login' => 'Username/email atau password tidak valid.',
        ]);
    }
}
