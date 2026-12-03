<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\Payment;
use App\Models\ServiceRequest;
use App\Services\ActivityLogger;
use App\Services\FinancialTrendService;
use Illuminate\Http\Request;

class ReportsController extends Controller
{
    public function index(Request $r)
    {
        $filters = $r->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from']);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        abort_if($from > $to, 422, 'End date must be on or after start date.');
        $invoices = Invoice::whereBetween('billing_date', [$from, $to])->whereNotIn('status', ['draft', 'cancelled']);
        $payments = Payment::where('payment_status', 'completed')->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to);
        $billed = (clone $invoices)->sum('total_amount');
        $collected = (clone $payments)->sum('amount');
        $outstanding = 0;
        (clone $invoices)->withSum(['payments as received' => fn ($q) => $q->where('payment_status', 'completed')], 'amount')->chunkById(200, function ($rows) use (&$outstanding) {
            foreach ($rows as $i) {
                $outstanding += max(0, round((float) $i->total_amount * 100) - round((float) $i->received * 100));
            }
        });
        $tickets = ServiceRequest::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $jobs = JobOrder::whereDate('created_at', '>=', $from)->whereDate('created_at', '<=', $to)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $subscribers = Customer::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $methods = (clone $payments)->selectRaw('payment_method, sum(amount) as total')->groupBy('payment_method')->pluck('total', 'payment_method');
        $resolvedCount = 0;
        $resolutionSeconds = 0;
        ServiceRequest::whereNotNull('resolved_at')->whereDate('resolved_at', '>=', $from)->whereDate('resolved_at', '<=', $to)->chunkById(200, function ($rows) use (&$resolvedCount, &$resolutionSeconds) {
            foreach ($rows as $ticket) {
                $resolvedCount++;
                $resolutionSeconds += max(0, $ticket->created_at->diffInSeconds($ticket->resolved_at));
            }
        });
        $resolutionHours = $resolvedCount ? round($resolutionSeconds / $resolvedCount / 3600, 2) : null;
        if ($r->query('export') === 'csv') {
            app(ActivityLogger::class)->record('reports.exported', actor: $r->user(), metadata: compact('from', 'to'));

            return response()->streamDownload(function () use ($from, $to, $billed, $collected, $outstanding, $tickets, $jobs, $methods, $subscribers, $resolvedCount, $resolutionHours) {
                $f = fopen('php://output', 'w');
                fputcsv($f, ['Rincomm report', $from, $to]);
                fputcsv($f, ['Metric', 'Value']);
                fputcsv($f, ['Tickets resolved in period', $resolvedCount]);
                fputcsv($f, ['Average resolution hours', $resolutionHours ?? 'Not recorded']);
                foreach (['Billed' => $billed, 'Collected' => $collected, 'Outstanding for billed cohort (current)' => $outstanding / 100] as $k => $v) {
                    fputcsv($f, [$k, number_format($v, 2, '.', '')]);
                }
                foreach (['Tickets created' => $tickets, 'Jobs created' => $jobs, 'Subscriber status (current)' => $subscribers, 'Collections by method' => $methods] as $group => $rows) {
                    foreach ($rows as $key => $value) {
                        fputcsv($f, [$group.': '.preg_replace('/^[=+@-]/', "'", $key), $value]);
                    }
                }
                fclose($f);
            }, 'rincomm-report.csv', ['Content-Type' => 'text/csv']);
        }

        $monthlyTrend = app(FinancialTrendService::class)->monthly($from, $to);

        return view('operations.reports', compact('monthlyTrend', 'from', 'to', 'billed', 'collected', 'outstanding', 'tickets', 'jobs', 'subscribers', 'methods', 'resolvedCount', 'resolutionHours'));
    }
}
