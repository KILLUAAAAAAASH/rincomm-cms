<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AddonService;
use App\Models\Invoice;
use App\Services\ActivityLogger;
use App\Services\InvoiceLifecycleService;
use App\Services\MoneyService;
use App\Services\OperationalNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class PricingController extends Controller
{
    public function index()
    {
        return view('operations.pricing', ['addons' => AddonService::orderBy('name')->get()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['name' => 'required|string|max:120|unique:addon_services,name', 'price' => 'required|decimal:0,2|min:0|max:99999999.99']);
        DB::transaction(function () use ($data, $r) {
            $a = AddonService::create($data);
            app(ActivityLogger::class)->record('pricing.created', actor: $r->user(), metadata: ['addon_id' => $a->id]);
        });

        return back()->with('success', 'Add-on service created.');
    }

    public function update(Request $r, AddonService $addonService)
    {
        $data = $r->validate(['name' => ['required', 'string', 'max:120', Rule::unique('addon_services', 'name')->ignore($addonService->id)], 'price' => 'required|decimal:0,2|min:0|max:99999999.99', 'is_active' => 'required|boolean']);
        DB::transaction(function () use ($data, $r, $addonService) {
            $addonService->update($data);
            app(ActivityLogger::class)->record('pricing.updated', actor: $r->user(), metadata: ['addon_id' => $addonService->id]);
        });

        return back()->with('success', 'Add-on service updated.');
    }

    public function adjust(Request $r, Invoice $invoice)
    {
        $data = $r->validate(['request_key' => 'required|uuid', 'type' => 'required|in:credit,debit,addon', 'amount' => 'nullable|required_unless:type,addon|decimal:0,2|min:0.01|max:99999999.99', 'addon_service_id' => 'nullable|required_if:type,addon|integer|exists:addon_services,id', 'reason' => 'required|string|min:10|max:1000', 'current_password' => 'required|current_password']);
        DB::transaction(function () use ($invoice, $data, $r) {
            $i = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if (DB::table('invoice_adjustments')->where('request_key', $data['request_key'])->exists()) {
                return;
            }
            abort_if(in_array($i->status, ['paid', 'cancelled'], true), 422, 'Paid or cancelled invoices cannot be adjusted.');
            abort_if($i->payments()->where('payment_status', 'pending')->exists(), 422, 'Resolve pending payment attempts before adjusting this invoice.');
            $money = app(MoneyService::class);
            $amount = $data['amount'] ?? null;
            if ($data['type'] === 'addon') {
                $addon = AddonService::lockForUpdate()->findOrFail($data['addon_service_id']);
                abort_unless($addon->is_active, 422, 'The add-on service is inactive.');
                $amount = $addon->price;
            }
            $cents = $money->toCents($amount);
            abort_if($cents <= 0, 422, 'An invoice charge must be greater than zero.');
            $paid = $i->payments()->where('payment_status', 'completed')->lockForUpdate()->get()->sum(fn ($p) => $money->toCents($p->amount));
            $total = $money->toCents($i->total_amount) + ($data['type'] === 'credit' ? -$cents : $cents);
            abort_if($total < $paid || $total < 0 || $total > 9999999999, 422, 'Adjustment would exceed invoice limits or reduce the invoice below payments already received.');
            $field = $data['type'] === 'credit' ? 'discount_amount' : 'adjustment_amount';
            $fieldCents = $money->toCents($i->$field) + $cents;
            abort_if($fieldCents > 9999999999, 422, 'Adjustment would exceed the invoice field limit.');
            $i->$field = $money->toDecimal($fieldCents);
            $i->total_amount = $money->toDecimal($total);
            $i->save();
            $reason = $data['type'] === 'addon' ? $addon->name.': '.$data['reason'] : $data['reason'];
            DB::table('invoice_adjustments')->insert(['invoice_id' => $i->id, 'request_key' => $data['request_key'], 'type' => $data['type'], 'amount' => $money->toDecimal($cents), 'reason' => $reason, 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            app(InvoiceLifecycleService::class)->sync($i);
            app(ActivityLogger::class)->record('billing.adjusted', actor: $r->user(), metadata: ['invoice_id' => $i->id, 'type' => $data['type'], 'amount' => $amount, 'reason' => $reason]);
            app(OperationalNotificationService::class)->customer($i->customer, 'adjustment:'.$data['request_key'], 'Invoice adjustment', "Rincomm invoice {$i->invoice_number} was adjusted. New total: PHP {$i->total_amount}. Sign in for details.");
        });

        return back()->with('success', 'Invoice adjustment recorded.');
    }
}
