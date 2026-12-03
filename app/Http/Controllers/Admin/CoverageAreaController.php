<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\ServiceArea;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CoverageAreaController extends Controller
{
    public function index(Request $r)
    {
        $search = trim((string) $r->query('search', ''));
        $areas = ServiceArea::when($search, fn ($q) => $q->where(fn ($q) => $q->where('barangay', 'like', "%{$search}%")->orWhere('city_municipality', 'like', "%{$search}%")))->orderBy('province')->orderBy('city_municipality')->orderBy('barangay')->paginate(15)->withQueryString();

        return view('operations.coverage', compact('areas', 'search'));
    }

    public function create()
    {
        return view('operations.coverage-form', ['area' => new ServiceArea]);
    }

    public function edit(ServiceArea $serviceArea)
    {
        return view('operations.coverage-form', ['area' => $serviceArea]);
    }

    public function store(Request $r)
    {
        return $this->save($r, new ServiceArea);
    }

    public function update(Request $r, ServiceArea $serviceArea)
    {
        return $this->save($r, $serviceArea);
    }

    private function save(Request $r, ServiceArea $area)
    {
        $r->merge(['province' => trim((string) $r->province), 'city_municipality' => trim((string) $r->city_municipality), 'barangay' => trim((string) $r->barangay)]);
        $data = $r->validate(['province' => 'required|string|max:255', 'city_municipality' => 'required|string|max:255', 'barangay' => ['required', 'string', 'max:255', Rule::unique('service_areas')->where(fn ($q) => $q->where('province', $r->province)->where('city_municipality', $r->city_municipality))->ignore($area->id)], 'postal_code' => 'nullable|string|max:10', 'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90', 'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180', 'is_serviceable' => 'required|boolean', 'notes' => 'nullable|string|max:2000']);
        DB::transaction(function () use ($area, $data, $r) {
            $area->fill($data)->save();
            app(ActivityLogger::class)->record('coverage.saved', actor: $r->user(), description: 'Coverage area updated', metadata: ['service_area_id' => $area->id]);
        });

        return redirect()->route('admin.coverage.index')->with('success', 'Coverage area saved.');
    }

    public function assign(Request $r, Customer $customer)
    {
        $data = $r->validate(['service_area_id' => ['nullable', 'integer', 'exists:service_areas,id']]);
        DB::transaction(function () use ($customer, $data, $r) {
            $customer->service_area_id = $data['service_area_id'];
            $customer->save();
            app(ActivityLogger::class)->record('coverage.customer_assigned', actor: $r->user(), metadata: ['customer_id' => $customer->id, 'service_area_id' => $customer->service_area_id]);
        });

        return back()->with('success', 'Subscriber coverage area updated.');
    }
}
