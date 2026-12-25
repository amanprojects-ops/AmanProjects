<?php

namespace App\Console\Commands;

use App\Mail\CallReminderMail;
use App\Models\LeadCallSchedule;
use App\Models\User;
use App\Services\SelfHostedWebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendCallRemindersCommand extends Command
{
    protected $signature = 'calls:send-reminders {--dry-run : List due reminders without sending}';

    protected $description = 'Send self-hosted email and Web Push notifications for due customer call schedules';

    public function handle(SelfHostedWebPushService $webPush): int
    {
        if (!Schema::hasTable('lead_call_schedules')) {
            $this->warn('lead_call_schedules table does not exist yet. Run php artisan migrate.');
            return self::SUCCESS;
        }

        $now = now();
        $dryRun = (bool) $this->option('dry-run');

        $candidates = LeadCallSchedule::with(['lead', 'user'])
            ->pending()
            ->whereHas('lead')
            ->where('scheduled_at', '>=', $now->copy()->subHours(24))
            ->where('scheduled_at', '<=', $now->copy()->addHours(24))
            ->where(function ($q) {
                $q->whereNull('email_reminded_at')
                  ->orWhereNull('push_reminded_at');
            })
            ->orderBy('scheduled_at')
            ->get();

        $due = $candidates->filter(function (LeadCallSchedule $s) use ($now) {
            $window = max(0, (int) $s->remind_before_minutes);
            return $s->scheduled_at->isPast() || $now->diffInMinutes($s->scheduled_at, false) <= $window;
        });

        if ($due->isEmpty()) {
            $this->info('No due call reminders right now.');
            return self::SUCCESS;
        }

        $fallbackAdmins = null;
        $emailsSent = 0;
        $pushesSent = 0;

        foreach ($due as $schedule) {
            $recipients = collect();
            if ($schedule->user) {
                $recipients->push($schedule->user);
            } else {
                if ($fallbackAdmins === null) {
                    $fallbackAdmins = User::all()->filter(
                        fn (User $u) => method_exists($u, 'hasRole') ? ($u->hasRole('super-admin') || $u->hasRole('admin')) : true
                    );
                    if ($fallbackAdmins->isEmpty()) {
                        $fallbackAdmins = User::take(1)->get();
                    }
                }
                $recipients = $fallbackAdmins;
            }

            $leadName = $schedule->lead?->business_name ?? "Lead #{$schedule->lead_id}";
            $timeText = $schedule->scheduled_at?->format('M d, h:i A') ?? '';

            if ($dryRun) {
                $this->line("[DRY RUN] Due: {$leadName} at {$timeText} → " . $recipients->pluck('email')->join(', '));
                continue;
            }

            // 1. Self-hosted Email Reminder (Laravel Mail / SMTP)
            if (is_null($schedule->email_reminded_at)) {
                $sentAnyEmail = false;
                foreach ($recipients as $recipient) {
                    if (empty($recipient->email)) {
                        continue;
                    }
                    try {
                        Mail::to($recipient->email)->send(new CallReminderMail($schedule));
                        $sentAnyEmail = true;
                        $emailsSent++;
                    } catch (\Throwable $e) {
                        Log::warning('CallReminder email failed: ' . $e->getMessage(), [
                            'schedule_id' => $schedule->id,
                            'recipient'   => $recipient->email,
                        ]);
                    }
                }
                if ($sentAnyEmail) {
                    $schedule->update(['email_reminded_at' => now()]);
                }
            }

            // 2. Self-hosted Web Push Reminder (VAPID / minishlink/web-push)
            if (is_null($schedule->push_reminded_at) && Schema::hasTable('push_subscriptions')) {
                $sentAnyPush = false;
                $payload = [
                    'title' => ($schedule->is_overdue ? '⏰ Overdue Call: ' : '📞 Call Reminder: ') . $leadName,
                    'body'  => trim("{$timeText}" . ($schedule->lead?->primary_phone ? " · {$schedule->lead->primary_phone}" : '') . ($schedule->notes ? " — {$schedule->notes}" : '')),
                    'url'   => route('admin.leads.show', $schedule->lead_id),
                    'tag'   => 'call-reminder-' . $schedule->id,
                ];

                foreach ($recipients as $recipient) {
                    $res = $webPush->sendToUser($recipient, $payload);
                    if (($res['sent'] ?? 0) > 0) {
                        $sentAnyPush = true;
                        $pushesSent += $res['sent'];
                    }
                }
                if ($sentAnyPush) {
                    $schedule->update(['push_reminded_at' => now()]);
                }
            }
        }

        $this->info("Reminders processed: {$due->count()} due, {$emailsSent} email(s) sent, {$pushesSent} push alert(s) sent.");
        return self::SUCCESS;
    }
}
