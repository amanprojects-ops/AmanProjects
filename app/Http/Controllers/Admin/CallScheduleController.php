<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\CallReminderMail;
use App\Models\Lead;
use App\Models\LeadCallSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class CallScheduleController extends Controller
{
    /**
     * Daily Call Schedules & Reminders Dashboard (supports multiple calls per day).
     */
    public function index(Request $request): View
    {
        $tableReady = Schema::hasTable('lead_call_schedules');
        $filter = $request->get('filter', 'today_and_overdue');
        $selectedDate = $request->get('date', '');
        $priority = $request->get('priority', '');
        $search = trim((string) $request->get('search', ''));

        if (!$tableReady) {
            return view('admin.call-schedules.index', [
                'tableReady'      => false,
                'groupedSchedules'=> collect(),
                'stats'           => ['overdue' => 0, 'today' => 0, 'tomorrow' => 0, 'upcoming' => 0, 'completed_today' => 0],
                'leads'           => Lead::active()->orderBy('business_name')->get(['id', 'business_name', 'primary_phone']),
                'filter'          => $filter,
                'selectedDate'    => $selectedDate,
                'priority'        => $priority,
                'search'          => $search,
            ]);
        }

        $currentUser = $request->user();
        $canViewAllCalls = $currentUser && ($currentUser->isAdmin() || $currentUser->hasPermission('calls.view_all'));

        $query = LeadCallSchedule::with(['lead', 'user'])
            ->whereHas('lead', fn ($q) => $q->whereNull('deleted_at'));

        if (!$canViewAllCalls && $currentUser) {
            $query->where(function ($sub) use ($currentUser) {
                $sub->where('user_id', $currentUser->id)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $currentUser->id));
            });
        }

        if ($selectedDate) {
            $query->whereDate('scheduled_date', $selectedDate);
        } else {
            switch ($filter) {
                case 'overdue':
                    $query->overdue();
                    break;
                case 'today':
                    $query->pending()->whereDate('scheduled_date', today());
                    break;
                case 'tomorrow':
                    $query->pending()->whereDate('scheduled_date', today()->addDay());
                    break;
                case 'upcoming':
                    $query->pending()->whereDate('scheduled_date', '>', today());
                    break;
                case 'completed':
                    $query->where('status', 'completed');
                    break;
                case 'all':
                    break;
                case 'today_and_overdue':
                default:
                    $filter = 'today_and_overdue';
                    $query->pending()->whereDate('scheduled_date', '<=', today());
                    break;
            }
        }

        if ($priority && in_array($priority, ['low', 'normal', 'high', 'urgent'], true)) {
            $query->where('priority', $priority);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('notes', 'like', "%{$search}%")
                  ->orWhere('outcome', 'like', "%{$search}%")
                  ->orWhereHas('lead', function ($lq) use ($search) {
                      $lq->where('business_name', 'like', "%{$search}%")
                         ->orWhere('primary_phone', 'like', "%{$search}%");
                  });
            });
        }

        $schedules = $filter === 'completed'
            ? $query->orderByDesc('completed_at')->get()
            : $query->orderBy('scheduled_at')->get();

        // Group calls cleanly by date so multiple calls on the same day appear together in time order
        $groupedSchedules = $schedules->groupBy(function (LeadCallSchedule $item) {
            return $item->scheduled_date ? $item->scheduled_date->format('Y-m-d') : 'unscheduled';
        });

        $stats = [
            'overdue'         => LeadCallSchedule::overdue()->whereHas('lead')->count(),
            'today'           => LeadCallSchedule::pending()->whereDate('scheduled_date', today())->whereHas('lead')->count(),
            'tomorrow'        => LeadCallSchedule::pending()->whereDate('scheduled_date', today()->addDay())->whereHas('lead')->count(),
            'upcoming'        => LeadCallSchedule::pending()->whereDate('scheduled_date', '>', today())->whereHas('lead')->count(),
            'completed_today' => LeadCallSchedule::where('status', 'completed')->whereDate('completed_at', today())->count(),
        ];

        $leadsQuery = Lead::active()->orderBy('business_name');
        if (!$canViewAllCalls && $currentUser) {
            $leadsQuery->where('assigned_user_id', $currentUser->id);
        }
        $leads = $leadsQuery->get(['id', 'business_name', 'primary_phone']);

        return view('admin.call-schedules.index', compact(
            'tableReady',
            'groupedSchedules',
            'stats',
            'leads',
            'filter',
            'selectedDate',
            'priority',
            'search'
        ));
    }

    /**
     * Store a new customer call follow-up schedule.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'lead_id'               => 'required|exists:leads,id',
            'scheduled_date'        => 'required|date',
            'scheduled_time'        => 'required|date_format:H:i',
            'remind_before_minutes' => 'nullable|integer|min:0|max:1440',
            'priority'              => 'nullable|in:low,normal,high,urgent',
            'call_type'             => 'nullable|in:phone,whatsapp,video,follow_up',
            'notes'                 => 'nullable|string|max:2000',
        ]);

        $scheduledAt = Carbon::parse($validated['scheduled_date'] . ' ' . $validated['scheduled_time']);

        $schedule = LeadCallSchedule::create([
            'lead_id'               => $validated['lead_id'],
            'user_id'               => $request->user()?->id,
            'scheduled_date'        => $validated['scheduled_date'],
            'scheduled_time'        => $validated['scheduled_time'],
            'scheduled_at'          => $scheduledAt,
            'remind_before_minutes' => $validated['remind_before_minutes'] ?? 15,
            'priority'              => $validated['priority'] ?? 'normal',
            'call_type'             => $validated['call_type'] ?? 'phone',
            'status'                => 'pending',
            'notes'                 => $validated['notes'] ?? null,
        ]);

        $leadName = $schedule->lead?->business_name ?? 'Lead';
        return back()->with(
            'success',
            "Call scheduled for {$leadName} on {$scheduledAt->format('M d, Y h:i A')}."
        );
    }

    /**
     * Update / Reschedule an existing call follow-up.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $schedule = LeadCallSchedule::findOrFail($id);

        $validated = $request->validate([
            'scheduled_date'        => 'required|date',
            'scheduled_time'        => 'required',
            'remind_before_minutes' => 'nullable|integer|min:0|max:1440',
            'priority'              => 'nullable|in:low,normal,high,urgent',
            'call_type'             => 'nullable|in:phone,whatsapp,video,follow_up',
            'status'                => 'required|in:pending,completed,missed,rescheduled,cancelled',
            'notes'                 => 'nullable|string|max:2000',
            'outcome'               => 'nullable|string|max:2000',
        ]);

        $timeFormatted = Carbon::parse($validated['scheduled_time'])->format('H:i:s');
        $scheduledAt = Carbon::parse($validated['scheduled_date'] . ' ' . $timeFormatted);

        $schedule->update([
            'scheduled_date'        => $validated['scheduled_date'],
            'scheduled_time'        => $timeFormatted,
            'scheduled_at'          => $scheduledAt,
            'remind_before_minutes' => $validated['remind_before_minutes'] ?? $schedule->remind_before_minutes,
            'priority'              => $validated['priority'] ?? $schedule->priority,
            'call_type'             => $validated['call_type'] ?? $schedule->call_type,
            'status'                => $validated['status'],
            'notes'                 => $validated['notes'] ?? null,
            'outcome'               => $validated['outcome'] ?? null,
        ]);

        return back()->with(
            'success',
            "Call schedule updated ({$scheduledAt->format('M d, Y h:i A')} · " . ucfirst($validated['status']) . ")."
        );
    }

    /**
     * Quick one-click status update (e.g., Mark Completed / Missed / Reopen).
     */
    public function updateStatus(Request $request, int $id): RedirectResponse
    {
        $schedule = LeadCallSchedule::findOrFail($id);
        $validated = $request->validate([
            'status'  => 'required|in:pending,completed,missed,rescheduled,cancelled',
            'outcome' => 'nullable|string|max:2000',
        ]);

        $schedule->update([
            'status'  => $validated['status'],
            'outcome' => array_key_exists('outcome', $validated) && $validated['outcome'] !== null
                ? $validated['outcome']
                : $schedule->outcome,
        ]);

        return back()->with('success', 'Call status updated to ' . ucfirst($validated['status']) . '.');
    }

    /**
     * Delete a scheduled call entry.
     */
    public function destroy(int $id): RedirectResponse
    {
        $schedule = LeadCallSchedule::findOrFail($id);
        $schedule->delete();

        return back()->with('success', 'Scheduled call deleted.');
    }

    /**
     * Manually trigger an email reminder for a scheduled call via configured SMTP/Mail.
     */
    public function sendEmailReminder(Request $request, int $id): RedirectResponse
    {
        $schedule = LeadCallSchedule::with(['lead', 'user'])->findOrFail($id);
        $recipientEmail = $schedule->user?->email ?: $request->user()?->email;

        if (empty($recipientEmail)) {
            return back()->withErrors(['email' => 'No recipient email address found for this user.']);
        }

        try {
            Mail::to($recipientEmail)->send(new CallReminderMail($schedule));
            if (Schema::hasColumn('lead_call_schedules', 'email_reminded_at')) {
                $schedule->update(['email_reminded_at' => now()]);
            }
            return back()->with('success', "Email reminder sent to {$recipientEmail}.");
        } catch (\Throwable $e) {
            return back()->withErrors(['email' => 'Failed to send email: ' . $e->getMessage()]);
        }
    }

    /**
     * Lightweight JSON endpoint returning overdue and due-soon reminders for the admin panel toast alerts.
     */
    public function dueReminders(): JsonResponse
    {
        if (!Schema::hasTable('lead_call_schedules')) {
            return response()->json(['reminders' => [], 'badge_count' => 0]);
        }

        $currentUser = request()->user();
        $canViewAllCalls = $currentUser && ($currentUser->isAdmin() || $currentUser->hasPermission('calls.view_all'));

        $now = now();
        $dueQuery = LeadCallSchedule::with('lead:id,business_name,primary_phone,assigned_user_id')
            ->pending()
            ->whereHas('lead')
            ->where('scheduled_at', '<=', $now->copy()->addHours(24));

        if (!$canViewAllCalls && $currentUser) {
            $dueQuery->where(function ($sub) use ($currentUser) {
                $sub->where('user_id', $currentUser->id)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $currentUser->id));
            });
        }

        $pendingTodayOrOverdue = $dueQuery->orderBy('scheduled_at')->get();

        $reminders = $pendingTodayOrOverdue
            ->filter(function (LeadCallSchedule $s) use ($now) {
                $remindWindow = max(5, (int) $s->remind_before_minutes);
                return $s->scheduled_at->isPast() || $now->diffInMinutes($s->scheduled_at, false) <= $remindWindow;
            })
            ->take(5)
            ->values()
            ->map(function (LeadCallSchedule $s) {
                return [
                    'id'            => $s->id,
                    'lead_id'       => $s->lead_id,
                    'business_name' => $s->lead?->business_name ?? 'Lead',
                    'phone'         => $s->lead?->primary_phone ?? '',
                    'tel_href'      => $s->tel_href,
                    'whatsapp_url'  => $s->whatsapp_url,
                    'scheduled_at'  => $s->scheduled_at->format('M d, h:i A'),
                    'is_overdue'    => $s->is_overdue,
                    'priority'      => $s->priority,
                    'call_type'     => $s->call_type,
                    'notes'         => $s->notes ? mb_strimwidth($s->notes, 0, 120, '...') : '',
                    'lead_url'      => route('admin.leads.show', $s->lead_id),
                ];
            });

        $badgeCount = LeadCallSchedule::pending()
            ->whereHas('lead')
            ->whereDate('scheduled_date', '<=', today())
            ->count();

        return response()->json([
            'reminders'   => $reminders,
            'badge_count' => $badgeCount,
        ]);
    }
}
