<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\User\Locale;
use App\Support\LocaleCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate([
            'locale' => ['required', 'string', Rule::in(Locale::values())],
        ]);

        $locale = $request->string('locale')->toString();

        if ($request->user()) {
            $request->user()->update(['locale' => $locale]);
        }

        return LocaleCookie::attach(
            back(),
            $request,
            $locale,
        );
    }
}
