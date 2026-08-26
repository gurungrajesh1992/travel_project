<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ThemeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThemeSettingsController extends Controller
{
    public function edit(ThemeService $theme): View
    {
        $panels = collect(config('theme.panels'))
            ->mapWithKeys(fn ($panel) => [$panel => $theme->colors($panel)]);

        return view('admin.settings.theme', compact('panels'));
    }

    public function update(Request $request, ThemeService $theme): RedirectResponse
    {
        $rules = [];

        foreach (config('theme.panels') as $panel) {
            $keys = collect(array_keys(config("theme.defaults.{$panel}")))
                ->reject(fn ($key) => str_ends_with($key, '_content'));

            foreach ($keys as $key) {
                $rules["{$panel}.{$key}"] = ['required', 'string', 'max:20'];
            }
        }

        $data = $request->validate($rules);

        foreach ($data as $panel => $colors) {
            foreach ($colors as $key => $value) {
                $theme->set($panel, $key, $value);
            }
        }

        return back()->with('status', 'Theme colors updated.');
    }
}
