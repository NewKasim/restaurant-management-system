<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settings) {}

    public function edit(): View
    {
        Gate::authorize('update', Setting::class);

        return view('settings.edit', ['settings' => $this->settings->all()]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['logo', 'remove_logo']);
        $oldLogo = $this->settings->get('logo_path');

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $data['logo_path'] = null;
        }

        $this->settings->setMany($data);

        if (array_key_exists('logo_path', $data) && $oldLogo && $oldLogo !== $data['logo_path']) {
            Storage::disk('public')->delete($oldLogo);
        }

        return redirect()->route('settings.edit')->with('status', 'Settings saved successfully.');
    }
}
