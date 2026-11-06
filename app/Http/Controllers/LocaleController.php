<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\LocaleCookie;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate([
            'locale' => ['required', 'string', 'in:'.implode(',', array_keys(config('languages.available')))],
        ]);

        if ($request->user()) {
            $request->user()->update(['locale' => $request->string('locale')->toString()]);
        }

        return LocaleCookie::attach(
            back(),
            $request,
            $request->string('locale')->toString(),
        );
    }
}
