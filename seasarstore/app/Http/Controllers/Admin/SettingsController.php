<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        $settings = SystemSetting::query()->orderBy('setting_id')->first()
            ?? new SystemSetting([
                'store_name' => config('app.name'),
                'currency' => 'VND',
                'shipping_fee' => 0,
            ]);

        return view('admin.settings.edit', compact('settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'store_name' => ['required', 'string', 'max:255'],
            'store_email' => ['nullable', 'email', 'max:255'],
            'currency' => ['required', Rule::in(['VND'])],
            'shipping_fee' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
        ], [
            'currency.in' => 'Hiện tại cửa hàng chỉ hỗ trợ đồng Việt Nam (VND).',
        ]);

        DB::transaction(function () use ($validated): void {
            $settings = SystemSetting::query()->orderBy('setting_id')->lockForUpdate()->first();
            if ($settings) {
                $settings->update($validated);

                return;
            }

            SystemSetting::create($validated);
        });

        return to_route('admin.settings.edit')->with('success', 'Cài đặt cửa hàng đã được cập nhật.');
    }
}
