<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        return view('admin.settings', [
            'definitions' => Settings::DEFINITIONS,
            'values' => collect(Settings::DEFINITIONS)->map(fn ($d, $key) => $settings->get($key)),
        ]);
    }

    public function update(Request $request, Settings $settings): RedirectResponse
    {
        $rules = collect(Settings::DEFINITIONS)->mapWithKeys(fn (array $d, string $key) => [
            $this->field($key) => is_bool($d['default'])
                ? ['nullable', 'boolean']
                : ['required', 'integer', 'min:'.$d['min'], 'max:'.$d['max']],
        ])->all();

        $attributes = collect(Settings::DEFINITIONS)->mapWithKeys(fn (array $d, string $key) => [$this->field($key) => strtolower($d['label'])])->all();

        $validated = $request->validate($rules, [], $attributes);

        foreach (Settings::DEFINITIONS as $key => $definition) {
            $value = $validated[$this->field($key)] ?? false;
            $settings->set($key, is_bool($definition['default']) ? (bool) $value : (int) $value, $request->user()->id);
        }

        return redirect()->route('admin.settings')->with('status', 'Settings saved.');
    }

    /**
     * Form field name for a setting key ("eta.dwell_minutes" → "eta_dwell_minutes").
     */
    private function field(string $key): string
    {
        return str_replace('.', '_', $key);
    }
}
