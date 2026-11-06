<?php

declare(strict_types=1);

namespace App\Http\Controllers\App\Settings;

use App\Http\Controllers\App\Controller;
use App\Support\Billing\PlanEntitlements;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class UsageController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        if (config('trypost.self_hosted')) {
            return redirect()->route('app.calendar');
        }

        abort_unless($request->user()->isAccountOwner(), SymfonyResponse::HTTP_FORBIDDEN);

        $account = $request->user()->account;

        $workspace = $request->user()->currentWorkspace;

        return Inertia::render('settings/account/Usage', [
            'usage' => [
                ...$account->usage(),
                ...$account->featureLimits(),
                'editorSeatsUsed' => $workspace
                    ? PlanEntitlements::editorSeatsUsed($workspace)
                    : 0,
            ],
        ]);
    }
}
