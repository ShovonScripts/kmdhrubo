<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $title = 'Two-Factor Authentication';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.two-factor-settings';

    public ?string $code = null;

    public ?string $pendingSecret = null;

    public ?string $qrCodeUrl = null;

    public function mount(): void
    {
        $user = $this->getAuthenticatedUser()->fresh();

        if ($user && ! $user->two_factor_secret) {
            $google2fa = new Google2FA;
            $this->pendingSecret = $google2fa->generateSecretKey();
            $this->qrCodeUrl = $google2fa->getQRCodeUrl(
                (string) config('app.name', 'KM Dhrubo'),
                $user->email,
                $this->pendingSecret,
            );
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label('Authentication Code')
                ->placeholder('6-digit TOTP code')
                ->required()
                ->length(6),
        ]);
    }

    public function verify(): void
    {
        $user = $this->getAuthenticatedUser();
        $google2fa = new Google2FA;

        $secret = $user->two_factor_secret ?? $this->pendingSecret;
        if (! is_string($secret) || $secret === '') {
            Notification::make()->title('2FA secret missing')->danger()->send();

            return;
        }

        $isValid = $google2fa->verifyKey($secret, (string) $this->code);

        if (! $isValid) {
            Notification::make()->title('Invalid authentication code')->danger()->send();

            return;
        }

        if (! $user->hasConfirmedTwoFactor()) {
            $recoveryCodes = collect(range(1, 8))
                ->map(fn (): string => Str::upper(Str::random(10)))
                ->all();

            $user->forceFill([
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => $recoveryCodes,
                'two_factor_confirmed_at' => now(),
            ])->save();
        }

        session()->put('two_factor_verified', true);

        Notification::make()->title('Two-factor authentication verified')->success()->send();
        $this->redirect('/admin');
    }

    private function getAuthenticatedUser(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }
}
