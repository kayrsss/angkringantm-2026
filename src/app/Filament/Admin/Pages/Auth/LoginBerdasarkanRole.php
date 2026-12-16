<?php

namespace App\Filament\Admin\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Component;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Livewire\Features\SupportRedirects\Redirector;

class LoginBerdasarkanRole extends Login
{
    /*
    |--------------------------------------------------------------------------
    | BRANDING LOGIN
    |--------------------------------------------------------------------------
    */

    public function hasLogo(): bool
    {
        return false;
    }

    public function getTitle(): string | Htmlable
    {
        return 'Masuk';
    }

    public function getHeading(): string | Htmlable
    {
        $logoUrl = e(
            asset('images/logo-gerobak-angkringan-teras-malam.png')
        );

        return new HtmlString(<<<HTML
            <span class="angkringan-login-brand">

                <img
                    class="angkringan-login-brand-logo"
                    src="{$logoUrl}"
                    alt=""
                    width="76"
                    height="76"
                >

                <span class="angkringan-login-brand-name">
                    <span>
                        <span class="angkringan-brand-initial">A</span>ngkringan
                    </span>

                    <span>Teras Malam</span>
                </span>

            </span>

            <span class="angkringan-login-heading">
                Selamat Datang
            </span>
        HTML);
    }

    public function getSubheading(): string | Htmlable | null
    {
        return 'Masuk ke akun Anda.';
    }

    /*
    |--------------------------------------------------------------------------
    | FORM EMAIL
    |--------------------------------------------------------------------------
    */

    protected function getEmailFormComponent(): Component
    {
        return parent::getEmailFormComponent()
            ->label('Email');
    }

    /*
    |--------------------------------------------------------------------------
    | FORM PASSWORD
    |--------------------------------------------------------------------------
    */

    protected function getPasswordFormComponent(): Component
    {
        return parent::getPasswordFormComponent()
            ->label('Password')
            ->hint(
                filament()->hasPasswordReset()
                    ? new HtmlString(
                        Blade::render(
                            '<x-filament::link
                                :href="filament()->getRequestPasswordResetUrl()"
                                tabindex="3"
                            >
                                Lupa password?
                            </x-filament::link>'
                        )
                    )
                    : null
            );
    }

    /*
    |--------------------------------------------------------------------------
    | INGAT SAYA
    |--------------------------------------------------------------------------
    */

    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()
            ->label('Ingat saya');
    }

    /*
    |--------------------------------------------------------------------------
    | TOMBOL MASUK
    |--------------------------------------------------------------------------
    */

    protected function getAuthenticateFormAction(): Action
    {
        return parent::getAuthenticateFormAction()
            ->label('Masuk');
    }

    /*
    |--------------------------------------------------------------------------
    | INISIALISASI HALAMAN LOGIN
    |--------------------------------------------------------------------------
    */

    public function mount(): void
    {
        $user = Filament::auth()->user();

        if ($user instanceof User) {
            $panel = $this->panelTujuan($user);

            if ($panel !== null) {
                redirect()->to($panel->getUrl());

                return;
            }

            Filament::auth()->logout();
        }

        $this->form->fill();
    }

    /*
    |--------------------------------------------------------------------------
    | AUTENTIKASI PENGGUNA
    |--------------------------------------------------------------------------
    */

    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();

        $berhasil = Filament::auth()->attempt(
            $this->getCredentialsFromFormData($data),
            (bool) ($data['remember'] ?? false)
        );

        if (! $berhasil) {
            $this->throwFailureValidationException();
        }

        $user = Filament::auth()->user();

        $panel = $user instanceof User
            ? $this->panelTujuan($user)
            : null;

        if ($panel === null) {
            Filament::auth()->logout();

            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return new class($panel->getUrl()) implements LoginResponse {
            public function __construct(
                private string $url
            ) {
            }

            public function toResponse(
                $request
            ): RedirectResponse | Redirector {
                return redirect()->to($this->url);
            }
        };
    }

    /*
    |--------------------------------------------------------------------------
    | REDIRECT BERDASARKAN ROLE
    |--------------------------------------------------------------------------
    */

    private function panelTujuan(User $user): ?Panel
    {
        $admin = Filament::getPanel('admin');

        if (
            $user->hasAnyRole([
                'Super Admin',
                'super_admin',
                'admin_kasir',
            ])
            && $user->canAccessPanel($admin)
        ) {
            return $admin;
        }

        $supplier = Filament::getPanel('supplier');

        if (
            $user->hasRole('supplier')
            && $user->canAccessPanel($supplier)
        ) {
            return $supplier;
        }

        return null;
    }
}