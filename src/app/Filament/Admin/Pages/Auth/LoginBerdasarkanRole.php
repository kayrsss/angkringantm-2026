<?php

namespace App\Filament\Admin\Pages\Auth;

use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use DiogoGPinto\AuthUIEnhancer\Pages\Auth\Concerns\HasCustomLayout;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login;
use Filament\Panel;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class LoginBerdasarkanRole extends Login
{
    use HasCustomLayout;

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
