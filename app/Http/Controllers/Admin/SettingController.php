<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingsRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\SettingsManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', User::class);

        return view('admin.settings.index', [
            'values' => [
                'shop_name' => Setting::get('shop_name', 'BarberSync'),
                'open_time' => substr((string) Setting::get('open_time', '09:00'), 0, 5),
                'close_time' => substr((string) Setting::get('close_time', '19:00'), 0, 5),
                'slot_minutes' => Setting::integer('slot_minutes', 30),
                'cancel_cutoff_hours' => Setting::integer('cancel_cutoff_hours', 2),
                'auto_confirm' => Setting::boolean('auto_confirm', false),
            ],
        ]);
    }

    public function update(SettingsRequest $request, SettingsManager $manager): RedirectResponse
    {
        $manager->update($request->validated());

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Shop settings were saved.');
    }
}
