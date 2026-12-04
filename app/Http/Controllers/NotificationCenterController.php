<?php

namespace App\Http\Controllers;

use App\Models\MessageDelivery;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationCenterController extends Controller
{
    public function summary(Request $request)
    {
        $query = MessageDelivery::where('user_id', $request->user()->id)->where('channel', 'in_app')->whereNull('dismissed_at')->whereNull('read_at');

        return response()->json(['unread' => (clone $query)->count(), 'messages' => (clone $query)->latest('id')->limit(5)->get(['id', 'title', 'created_at'])->map(fn ($m) => ['title' => $m->title, 'time' => $m->created_at->diffForHumans()])])->header('Cache-Control', 'no-store, private');
    }

    public function readAll(Request $request)
    {
        MessageDelivery::where('user_id', $request->user()->id)->where('channel', 'in_app')->whereNull('dismissed_at')->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'All notifications marked as read.');
    }

    public function index(Request $r)
    {
        $management = in_array($r->user()->role, ['admin', 'staff'], true) && $r->boolean('delivery_log');
        $deleted = ! $management && $r->boolean('deleted');
        $query = MessageDelivery::with('user:id,name');
        if ($management) {
            $query->whereIn('channel', ['email', 'sms']);
            if ($r->integer('invoice_id') > 0) {
                $query->where('source_invoice_id', $r->integer('invoice_id'));
            }
        } else {
            $query->where('user_id', $r->user()->id)->where('channel', 'in_app');
            if ($deleted) {
                $query->whereNotNull('dismissed_at');
            } else {
                $query->whereNull('dismissed_at');
            }
        }
        $messages = $query->latest()->latest('id')->paginate(20)->withQueryString();

        return view('operations.notifications', compact('messages', 'management', 'deleted'));
    }

    public function read(Request $r, MessageDelivery $messageDelivery)
    {
        abort_unless($messageDelivery->user_id === $r->user()->id && $messageDelivery->channel === 'in_app', 404);
        $messageDelivery->update(['read_at' => now()]);

        return back();
    }

    public function dismiss(Request $request, MessageDelivery $messageDelivery)
    {
        $this->personalMessage($request, $messageDelivery);
        $messageDelivery->update(['dismissed_at' => now()]);

        return back()->with('dismissed_notification', $messageDelivery->id);
    }

    public function restore(Request $request, MessageDelivery $messageDelivery)
    {
        $this->personalMessage($request, $messageDelivery);
        $messageDelivery->update(['dismissed_at' => null]);

        return back()->with('success', 'Notification restored.');
    }

    private function personalMessage(Request $request, MessageDelivery $messageDelivery): void
    {
        abort_unless($messageDelivery->user_id === $request->user()->id && $messageDelivery->channel === 'in_app', 404);
    }

    public function retry(Request $r, MessageDelivery $messageDelivery)
    {
        abort_unless($r->user()->role === 'admin', 403);
        $r->validate(['confirm' => 'required|accepted']);
        DB::transaction(function () use ($messageDelivery, $r) {
            $m = MessageDelivery::lockForUpdate()->findOrFail($messageDelivery->id);
            abort_unless(in_array($m->status, ['failed', 'unknown'], true) && in_array($m->channel, ['email', 'sms'], true), 422);
            $m->update(['status' => 'queued', 'available_at' => now(), 'error_code' => null]);
            app(ActivityLogger::class)->record('notification.retried', actor: $r->user(), metadata: ['message_delivery_id' => $m->id]);
        });

        return back()->with('success', 'Message queued for another attempt.');
    }
}
