<?php

namespace App\Mail;

use App\Models\LeadCallSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CallReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LeadCallSchedule $schedule)
    {
        $this->schedule->loadMissing('lead');
    }

    public function envelope(): Envelope
    {
        $leadName = $this->schedule->lead?->business_name ?? "Lead #{$this->schedule->lead_id}";
        $timeText = $this->schedule->scheduled_at?->format('M d, h:i A') ?? '';
        $prefix = $this->schedule->is_overdue ? '⏰ Overdue Call' : '📞 Call Reminder';

        return new Envelope(
            subject: "{$prefix}: {$leadName} ({$timeText})",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.call-reminder',
        );
    }
}
