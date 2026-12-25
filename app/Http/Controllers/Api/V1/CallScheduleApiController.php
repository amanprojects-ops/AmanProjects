<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Mail\CallReminderMail;
use App\Models\Lead;
use App\Models\LeadCallSchedule;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class CallScheduleApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        if (!Schema::hasTable('lead_call_schedules')) {
            return response()->json([
                'status' => 'success',
                'data'   => [
                    'stats'     => ['overdue' => 0, 'today' => 0, 'tomorrow' => 0, 'upcoming' => 0, 'completed_today' => 0],
                    'schedules' => [],
                ],
            ]);
        }

        $user = $request->user();
        $canViewAll = $user->isAdmin() || $user->hasPermission('calls.view_all');

        $baseQuery = LeadCallSchedule::with(['lead:id,business_name,primary_phone,primary_email,category,assigned_user_id', 'user:id,name'])
            ->whereHas('lead', fn ($q) => $q->whereNull('deleted_at'));

        if (!$canViewAll) {
            $baseQuery->where(function ($sub) use ($user) {
                $sub->where('user_id', $user->id)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $user->id));
            });
        }

        $stats = [
            'overdue'         => (clone $baseQuery)->overdue()->count(),
            'today'           => (clone $baseQuery)->pending()->whereDate('scheduled_date', today())->count(),
            'tomorrow'        => (clone $baseQuery)->pending()->whereDate('scheduled_date', today()->addDay())->count(),
            'upcoming'        => (clone $baseQuery)->pending()->whereDate('scheduled_date', '>', today())->count(),
            'completed_today' => (clone $baseQuery)->where('status', 'completed')->whereDate('completed_at', today())->count(),
        ];

        $query = clone $baseQuery;
        $filter = $request->get('filter', 'today_and_overdue');
        $selectedDate = $request->get('date');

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
                    $query->pending()->whereDate('scheduled_date', '<=', today());
                    break;
            }
        }

        if ($request->filled('priority') && in_array($request->priority, ['low', 'normal', 'high', 'urgent'], true)) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('search')) {
            $term = trim($request->search);
            $query->where(function ($q) use ($term) {
                $q->where('notes', 'like', "%{$term}%")
                  ->orWhere('outcome', 'like', "%{$term}%")
                  ->orWhereHas('lead', fn ($lq) => $lq->where('business_name', 'like', "%{$term}%")
                      ->orWhere('primary_phone', 'like', "%{$term}%"));
            });
        }

        $items = ($filter === 'completed'
            ? $query->orderByDesc('completed_at')->get()
            : $query->orderBy('scheduled_at')->get()
        )->map(fn (LeadCallSchedule $s) => $this->transform($s))->values();

        return response()->json([
            'status' => 'success',
            'data'   => [
                'stats'     => $stats,
                'schedules' => $items,
            ],
        ]);
    }

    public function dueReminders(Request $request): JsonResponse
    {
        if (!Schema::hasTable('lead_call_schedules')) {
            return response()->json([
                'status' => 'success',
                'data'   => ['reminders' => [], 'badge_count' => 0],
            ]);
        }

        $user = $request->user();
        $canViewAll = $user->isAdmin() || $user->hasPermission('calls.view_all');
        $now = now();

        $dueQuery = LeadCallSchedule::with('lead:id,business_name,primary_phone,assigned_user_id')
            ->pending()
            ->whereHas('lead')
            ->where('scheduled_at', '<=', $now->copy()->addHours(24));

        if (!$canViewAll) {
            $dueQuery->where(function ($sub) use ($user) {
                $sub->where('user_id', $user->id)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $user->id));
            });
        }

        $list = $dueQuery->orderBy('scheduled_at')->get();

        $reminders = $list
            ->filter(fn (LeadCallSchedule $s) => $s->scheduled_at->isPast() || $now->diffInMinutes($s->scheduled_at, false) <= max(5, (int) $s->remind_before_minutes))
            ->take(10)
            ->values()
            ->map(fn (LeadCallSchedule $s) => $this->transform($s));

        $badgeQuery = LeadCallSchedule::pending()
            ->whereHas('lead')
            ->whereDate('scheduled_date', '<=', today());
        if (!$canViewAll) {
            $badgeQuery->where(function ($sub) use ($user) {
                $sub->where('user_id', $user->id)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('assigned_user_id', $user->id));
            });
        }

        return response()->json([
            'status' => 'success',
            'data'   => [
                'reminders'   => $reminders,
                'badge_count' => $badgeQuery->count(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'lead_id'               => 'required|exists:leads,id',
            'scheduled_date'        => 'required|date',
            'scheduled_time'        => 'required|string',
            'remind_before_minutes' => 'nullable|integer|min:0|max:1440',
            'priority'              => 'nullable|in:low,normal,high,urgent',
            'call_type'             => 'nullable|in:phone,whatsapp,video,follow_up',
            'notes'                 => 'nullable|string|max:2000',
        ]);

        $timeFormatted = Carbon::parse($validated['scheduled_time'])->format('H:i:s');
        $scheduledAt = Carbon::parse($validated['scheduled_date'] . ' ' . $timeFormatted);

        $schedule = LeadCallSchedule::create([
            'lead_id'               => $validated['lead_id'],
            'user_id'               => $request->user()?->id,
            'scheduled_date'        => $validated['scheduled_date'],
            'scheduled_time'        => $timeFormatted,
            'scheduled_at'          => $scheduledAt,
            'remind_before_minutes' => $validated['remind_before_minutes'] ?? 15,
            'priority'              => $validated['priority'] ?? 'normal',
            'call_type'             => $validated['call_type'] ?? 'phone',
            'status'                => 'pending',
            'notes'                 => $validated['notes'] ?? null,
        ]);

        $schedule->load(['lead:id,business_name,primary_phone,primary_email,category', 'user:id,name']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Call scheduled successfully.',
            'data'    => $this->transform($schedule),
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $schedule = LeadCallSchedule::findOrFail($id);
        $this->authorizeSchedule($request, $schedule);

        $validated = $request->validate([
            'scheduled_date'        => 'required|date',
            'scheduled_time'        => 'required|string',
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

        $schedule->load(['lead:id,business_name,primary_phone,primary_email,category', 'user:id,name']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Call schedule updated.',
            'data'    => $this->transform($schedule),
        ]);
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        $schedule = LeadCallSchedule::findOrFail($id);
        $this->authorizeSchedule($request, $schedule);

        $validated = $request->validate([
            'status'  => 'required|in:pending,completed,missed,rescheduled,cancelled',
            'outcome' => 'nullable|string|max:2000',
        ]);

        $schedule->update([
            'status'  => $validated['status'],
            'outcome' => $validated['outcome'] ?? $schedule->outcome,
        ]);

        $schedule->load(['lead:id,business_name,primary_phone,primary_email,category', 'user:id,name']);

        return response()->json([
            'status'  => 'success',
            'message' => 'Call status updated to ' . ucfirst($validated['status']) . '.',
            'data'    => $this->transform($schedule),
        ]);
    }

    public function sendEmailReminder(Request $request, int $id): JsonResponse
    {
        $schedule = LeadCallSchedule::with(['lead', 'user'])->findOrFail($id);
        $this->authorizeSchedule($request, $schedule);

        $recipientEmail = $schedule->user?->email ?: $request->user()?->email;
        if (empty($recipientEmail)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'No recipient email address found.',
            ], 422);
        }

        try {
            Mail::to($recipientEmail)->send(new CallReminderMail($schedule));
            if (Schema::hasColumn('lead_call_schedules', 'email_reminded_at')) {
                $schedule->update(['email_reminded_at' => now()]);
            }

            return response()->json([
                'status'  => 'success',
                'message' => "Email reminder sent to {$recipientEmail}.",
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Failed to send email: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $schedule = LeadCallSchedule::findOrFail($id);
        $this->authorizeSchedule($request, $schedule);
        $schedule->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Scheduled call deleted.',
        ]);
    }

    private function authorizeSchedule(Request $request, LeadCallSchedule $schedule): void
    {
        $user = $request->user();
        if ($user->isAdmin() || $user->hasPermission('calls.view_all')) {
            return;
        }
        $leadOwner = $schedule->lead?->assigned_user_id;
        if ($schedule->user_id !== $user->id && $leadOwner !== $user->id) {
            abort(403, 'You do not have permission to modify this call schedule.');
        }
    }

    private function transform(LeadCallSchedule $s): array
    {
        return [
            'id'                    => $s->id,
            'lead_id'               => $s->lead_id,
            'business_name'         => $s->lead?->business_name ?? 'Lead',
            'category'              => $s->lead?->category ?? '',
            'phone'                 => $s->lead?->primary_phone ?? '',
            'whatsapp_url'          => $s->whatsapp_url,
            'user_id'               => $s->user_id,
            'assigned_name'         => $s->user?->name ?? '',
            'scheduled_date'        => $s->scheduled_date?->format('Y-m-d'),
            'scheduled_date_label'  => $s->formatted_date,
            'scheduled_time'        => $s->scheduled_time ? Carbon::parse($s->scheduled_time)->format('H:i') : '',
            'scheduled_time_label'  => $s->formatted_time,
            'scheduled_at_label'    => $s->scheduled_at?->format('M d, Y h:i A'),
            'remind_before_minutes' => (int) $s->remind_before_minutes,
            'priority'              => $s->priority,
            'call_type'             => $s->call_type,
            'status'                => $s->status,
            'notes'                 => $s->notes ?? '',
            'outcome'               => $s->outcome ?? '',
            'is_overdue'            => (bool) $s->is_overdue,
            'is_due_soon'           => (bool) $s->is_due_soon,
        ];
    }
}
