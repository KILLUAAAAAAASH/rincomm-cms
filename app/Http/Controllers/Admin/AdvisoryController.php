<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Advisory;
use App\Models\ServiceArea;
use App\Services\ActivityLogger;
use App\Services\AdvisoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdvisoryController extends Controller
{
    public function index(Request $request)
    {
        return view('operations.advisories', ['advisories' => Advisory::with('areas')->when(in_array($request->query('type'), ['outage', 'maintenance', 'announcement'], true), fn ($q) => $q->where('type', $request->query('type')))->latest()->paginate(15)->withQueryString()]);
    }

    public function create()
    {
        return view('operations.advisory-form', ['areas' => ServiceArea::orderBy('province')->orderBy('city_municipality')->orderBy('barangay')->get()]);
    }

    public function store(Request $r)
    {
        $data = $r->validate(['type' => 'required|in:outage,maintenance,announcement', 'title' => 'required|string|max:160', 'message' => 'required|string|max:2000', 'severity' => 'required|in:info,warning,critical', 'starts_at' => 'required|date', 'ends_at' => 'nullable|date|after:starts_at', 'area_ids' => 'nullable|array|max:500', 'area_ids.*' => 'integer|distinct|exists:service_areas,id']);
        DB::transaction(function () use ($data, $r) {
            $advisory = Advisory::create(collect($data)->except('area_ids')->all() + ['created_by' => $r->user()->id]);
            $advisory->areas()->sync($data['area_ids'] ?? []);
            app(ActivityLogger::class)->record('advisory.created', actor: $r->user(), metadata: ['advisory_id' => $advisory->id]);
        });

        return redirect()->route('admin.advisories.index')->with('success', 'Draft saved. Review it before publishing.');
    }

    public function publish(Request $r, Advisory $advisory)
    {
        DB::transaction(function () use ($r, $advisory) {
            $a = Advisory::lockForUpdate()->findOrFail($advisory->id);
            abort_if($a->resolved_at || ($a->ends_at && $a->ends_at->lte(now())), 422, 'An expired or resolved advisory cannot be published.');
            if ($a->published_at) {
                return;
            }
            $a->update(['published_at' => now()]);
            app(AdvisoryService::class)->notify($a);
            app(ActivityLogger::class)->record('advisory.published', actor: $r->user(), metadata: ['advisory_id' => $a->id]);
        });

        return back()->with('success', 'Advisory published and notifications queued.');
    }

    public function resolve(Request $r, Advisory $advisory)
    {
        DB::transaction(function () use ($r, $advisory) {
            $a = Advisory::lockForUpdate()->findOrFail($advisory->id);
            abort_unless($a->published_at, 422, 'Publish an advisory before resolving it.');
            if ($a->resolved_at) {
                return;
            }
            $a->update(['resolved_at' => now()]);
            app(AdvisoryService::class)->notify($a, true);
            app(ActivityLogger::class)->record('advisory.resolved', actor: $r->user(), metadata: ['advisory_id' => $a->id]);
        });

        return back()->with('success', 'Advisory resolved and affected subscribers notified.');
    }
}
