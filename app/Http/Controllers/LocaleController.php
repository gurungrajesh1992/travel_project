<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cookie;

class LocaleController extends Controller
{
    public function switch(string $locale): RedirectResponse
    {
        abort_unless(in_array($locale, ['en', 'ko'], true), 404);

        Cookie::queue('locale', $locale, 60 * 24 * 365);

        return redirect()->back();
    }
}
