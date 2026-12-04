<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotificationJob;
use App\Models\NotificationLog;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(
        private readonly WhatsAppService $whatsAppService
    ) {}

    public function index(Request $request): View
    {
        $status = $request->query('status', '');
        $type = $request->query('recipient_type', '');

        $logs = NotificationLog::query()
            ->with(['member', 'payment'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($type !== '', fn ($q) => $q->where('recipient_type', $type))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'sent' => NotificationLog::query()->where('status', NotificationLog::STATUS_SENT)->count(),
            'pending' => NotificationLog::query()->where('status', NotificationLog::STATUS_PENDING)->count(),
            'failed' => NotificationLog::query()->where('status', NotificationLog::STATUS_FAILED)->count(),
        ];

        return view('admin.notifications.index', compact('logs', 'counts', 'status', 'type'));
    }

    public function retry(NotificationLog $notificationLog): RedirectResponse
    {
        if ($notificationLog->status === NotificationLog::STATUS_SENT) {
            return back()->with('warning', 'This notification was already sent.');
        }

        $notificationLog->update([
            'status' => NotificationLog::STATUS_PENDING,
            'error_message' => null,
        ]);

        SendWhatsAppNotificationJob::dispatch($notificationLog->id);

        return back()->with('success', 'WhatsApp notification re-queued for delivery.');
    }
}
