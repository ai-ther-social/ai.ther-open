<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();
    }

    protected function gate(): void
    {
        Gate::define('viewHorizon', function (?User $user = null): bool {
            if ($user === null || ! is_string($user->email ?? null)) {
                return false;
            }

            if ($user->canAccessAdmin()) {
                return true;
            }

            $email = strtolower(trim($user->email));

            if ($email === '') {
                return false;
            }

            $allowedEmails = array_filter(array_map(
                fn (string $value): string => strtolower(trim($value)),
                explode(',', (string) config('horizon.allowed_emails', '')),
            ));

            $adminEmails = array_filter(array_map(
                fn (mixed $value): string => is_string($value) ? strtolower(trim($value)) : '',
                (array) config('trypost.admin.emails', []),
            ));

            return in_array($email, $allowedEmails, true)
                || in_array($email, $adminEmails, true);
        });
    }
}
