<?php

declare(strict_types=1);

namespace App\Http\Controllers\App;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class BillingAddressController extends Controller
{
    public function create(Request $request): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        $user = $request->user();

        abort_unless($user->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        $account = $user->accountOrFail();

        if ($account->hasCompleteBillingAddress()) {
            return redirect()->route('app.subscribe', array_filter([
                'plan' => $request->string('plan')->toString(),
                'interval' => 'yearly',
                'method' => $request->string('method')->toString(),
            ]));
        }

        return Inertia::render('billing/Address', [
            'address' => $account->billingAddressPayload(),
            'plan' => $request->string('plan')->toString() ?: null,
            'method' => $request->string('method')->toString() ?: null,
        ]);
    }
}
