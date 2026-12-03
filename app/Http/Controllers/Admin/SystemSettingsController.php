<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BillingSetting;
use App\Models\SystemSetting;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SystemSettingsController extends Controller
{
    public function index()
    {
        return view('operations.settings', ['settings' => SystemSetting::pluck('value', 'key'), 'policy' => BillingSetting::where('setting_key', 'default')->first()]);
    }

    public function update(Request $r)
    {
        $data = $r->validate(['company_name' => 'required|string|max:160', 'company_address' => 'nullable|string|max:500', 'company_phone' => 'nullable|string|max:60', 'company_email' => 'nullable|email|max:255', 'soa_footer' => 'nullable|string|max:1000', 'billing_cycle_months' => 'required|integer|min:1|max:12', 'disconnection_notice_days' => 'required|integer|min:0|max:90', 'current_password' => 'required|current_password']);
        DB::transaction(function () use ($data, $r) {
            foreach (['company_name', 'company_address', 'company_phone', 'company_email', 'soa_footer'] as $key) {
                SystemSetting::updateOrCreate(['key' => $key], ['value' => $data[$key] ?? '']);
            }
            BillingSetting::updateOrCreate(['setting_key' => 'default'], collect($data)->only(['billing_cycle_months', 'disconnection_notice_days'])->all());
            app(ActivityLogger::class)->record('settings.updated', actor: $r->user(), description: 'Company, SOA and billing policy updated.');
        });

        return back()->with('success', 'Settings saved. Billing policy changes apply to future calculations.');
    }
}
