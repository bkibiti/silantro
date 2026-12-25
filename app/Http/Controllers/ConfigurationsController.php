<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConfigurationsController extends Controller
{
    /**
     * The only settings this app uses.
     */
    public const KEYS = ['group_name'];

    public function index(): View
    {
        $settings = Setting::whereIn('name', self::KEYS)->pluck('value', 'name');

        return view('configurations.index', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'group_name' => 'required|string|max:150',
        ]);

        foreach (self::KEYS as $key) {
            $this->save($key, $data[$key] ?? null);
        }

        session()->flash('alert-success', 'Settings saved successfully!');

        return back();
    }

    private function save(string $key, ?string $value): void
    {
        Setting::where('name', $key)->update([
            'value' => $value,
            'updated_by' => auth()->id(),
        ]);
    }
}
