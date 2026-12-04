<?php

namespace App\Observers;

use App\Models\Customer;
use App\Models\CustomerProfileUpdateRequest;
use App\Models\Invoice;
use App\Models\JobOrder;
use App\Models\PaymentProofSubmission;
use App\Models\PaymentReceipt;
use App\Models\PlanChangeRequest;
use App\Models\RelocationRequest;
use App\Models\ServiceApplication;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Models\Technician;
use App\Models\TicketMessage;
use App\Services\OperationalNotificationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OperationalNotificationObserver
{
    public function saving(Model $m): void
    {
        if ($m instanceof ServiceRequest && $m->isDirty('status')) {
            if ($m->status === 'resolved' && ! $m->resolved_at) {
                $m->resolved_at = now();
            }
            if ($m->status === 'closed' && ! $m->closed_at) {
                $m->closed_at = now();
            }
        }
    }

    public function created(Model $m): void
    {
        $this->handle($m, true);
    }

    public function updated(Model $m): void
    {
        $this->handle($m, false);
    }

    private function handle(Model $m, bool $new): void
    {
        $changed = $m->wasChanged('status');
        $n = app(OperationalNotificationService::class);
        $event = get_class($m).':'.$m->getKey().':'.Str::uuid();
        if ($m instanceof Invoice) {
            if (($new || $changed) && $m->status === 'issued') {
                $n->customer($m->customer, 'invoice:'.$m->id, 'Monthly invoice available', "Rincomm invoice {$m->invoice_number}: PHP {$m->total_amount}. Due {$m->due_date?->format('M d, Y')}. Sign in to view your SOA.");
            }
            if ($m->wasChanged('disconnection_notice_triggered_at') && $m->disconnection_notice_triggered_at) {
                $cutoff = $m->scheduledDisconnectionDate()->format('M d, Y');
                $n->customer($m->customer, 'disconnection:'.$m->id, 'Disconnection notice', "Rincomm: Invoice {$m->invoice_number} remains overdue. If the balance remains unpaid, service disconnection is scheduled for {$cutoff}. Sign in to view your bill.");
            }
        } elseif ($m instanceof PaymentReceipt && $new) {
            $n->customer($m->payment?->customer, 'receipt:'.$m->id, 'Payment receipt available', "Rincomm received PHP {$m->amount_paid}. Receipt {$m->receipt_number} is available in your account. Thank you.");
        } elseif ($m instanceof ServiceRequest) {
            if (! $m->ticket_number) {
                return;
            }
            $new = $new || ($m->wasChanged('ticket_number') && ! $m->getOriginal('ticket_number'));
            if ($new || $changed) {
                $n->customer($m->customer, $event, 'Ticket update', "Rincomm ticket {$m->ticket_number}: {$m->status}. Sign in to view progress.", ['in_app']);
            }
            if ($changed && $m->status === 'resolved') {
                $n->customer($m->customer, 'completion:ticket:'.$m->id, 'Service completed', "Rincomm: Support ticket {$m->ticket_number} has been resolved. Sign in for details.", ['sms']);
            }
            if ($new) {
                $n->staff($event, 'New support ticket', "Ticket {$m->ticket_number} needs review.");
            }
            if ($m->wasChanged('assigned_user_id') && $m->assigned_user_id) {
                $n->user($m->assignedUser()->first(), $event.':assignment', 'Ticket assigned', "Ticket {$m->ticket_number} has been assigned to you.");
            }
        } elseif ($m instanceof TicketMessage && $new) {
            $ticket = $m->serviceRequest;
            if ($ticket && $m->user?->role === 'customer') {
                $n->staff($event, 'Customer replied', "A customer replied to ticket {$ticket->ticket_number}.");
            } elseif ($ticket) {
                $n->customer($ticket->customer, $event, 'New ticket reply', "Rincomm replied to ticket {$ticket->ticket_number}. Sign in to read the response.");
            }
        } elseif ($m instanceof JobOrder) {
            if (str_starts_with((string) $m->job_order_number, 'PENDING-')) {
                return;
            }
            $new = $new || ($m->wasChanged('job_order_number') && str_starts_with((string) $m->getOriginal('job_order_number'), 'PENDING-'));
            if ($new || $changed || $m->wasChanged(['scheduled_date', 'scheduled_time', 'technician_id'])) {
                $body = "Rincomm job {$m->job_order_number}: {$m->status}. Schedule: ".($m->scheduled_date?->format('M d, Y') ?: 'To be confirmed').' '.($m->scheduled_time ?: '').'.';
                // Resolve the current foreign key rather than a relationship cached before assignment.
                $lead = Technician::with('user')->find($m->technician_id);
                $assignmentChanged = $m->wasChanged('technician_id');
                $title = ($new || $assignmentChanged) && $m->technician_id ? 'Job assigned' : 'Job order update';
                $n->user($lead?->user, $event, $title, $body);
                $n->customer($m->customer, $event, 'Service visit update', $body);
                if ($changed && $m->status === 'completed') {
                    $issue = $m->service_request_id ? 'ticket:'.$m->service_request_id : 'job:'.$m->id;
                    $n->customer($m->customer, 'completion:'.$issue, 'Service completed', "Rincomm: Service job {$m->job_order_number} is complete. Sign in for details.", ['sms']);
                }
                if ($m->wasChanged('technician_id') && $m->getOriginal('technician_id')) {
                    $old = Technician::find($m->getOriginal('technician_id'));
                    $n->user($old?->user, $event.':removed', 'Job reassigned', "Job {$m->job_order_number} is no longer assigned to you.");
                }
            }
        } elseif ($m instanceof ServiceApplication) {
            if (str_starts_with((string) $m->application_number, 'TMP-')) {
                return;
            }
            $new = $new || ($m->wasChanged('application_number') && str_starts_with((string) $m->getOriginal('application_number'), 'TMP-'));
            if ($new || $changed) {
                $n->user($m->user, $event, 'Application update', "Rincomm application {$m->application_number}: {$m->status}. Sign in for details.");
            }
            if ($new) {
                $n->staff($event, 'New service application', "Application {$m->application_number} needs review.");
            }
            if ($changed && $m->status === 'approved') {
                Customer::where('user_id', $m->user_id)->update(['service_area_id' => $m->service_area_id]);
            }
        } elseif ($m instanceof PlanChangeRequest || $m instanceof RelocationRequest || $m instanceof CustomerProfileUpdateRequest || $m instanceof PaymentProofSubmission) {
            if (! $new && ! $changed) {
                return;
            }
            $label = match (true) {
                $m instanceof PlanChangeRequest => 'Plan change', $m instanceof RelocationRequest => 'Relocation', $m instanceof PaymentProofSubmission => 'Payment proof',default => 'Profile update'
            };
            $customer = $m->customer;
            if ($m instanceof PaymentProofSubmission) {
                $customer = $m->invoice?->customer;
            }
            // Plan-change decisions already send email through the existing workflow.
            $channels = $m instanceof PlanChangeRequest ? ['in_app'] : ['in_app', 'email'];
            $n->customer($customer, $event, $label.' update', "Rincomm {$label} request #{$m->id}: {$m->status}. Sign in for details.", $channels);
            if ($new) {
                $n->staff($event, $label.' request', "{$label} request #{$m->id} needs review.");
            }
            if ($m instanceof RelocationRequest && $changed && $m->status === 'completed') {
                Customer::whereKey($m->customer_id)->update(['service_area_id' => $m->requested_service_area_id]);
            }
        } elseif ($m instanceof Customer && $changed) {
            $n->customer($m, $event, 'Account status update', "Rincomm account {$m->customer_code}: {$m->status}. Contact support if you need assistance.");
        } elseif ($m instanceof Subscription && $changed) {
            $n->customer($m->customer, $event, 'Subscription status update', "Your Rincomm subscription is now {$m->status}. Sign in for details.");
        }
    }
}
