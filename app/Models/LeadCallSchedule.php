<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class LeadCallSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'user_id',
        'scheduled_date',
        'scheduled_time',
        'scheduled_at',
        'remind_before_minutes',
        'status',
        'priority',
        'call_type',
        'notes',
        'outcome',
        'completed_at',
        'email_reminded_at',
        'push_reminded_at',
    ];

    protected $casts = [
        'scheduled_date'        => 'date',
        'scheduled_at'          => 'datetime',
        'completed_at'          => 'datetime',
        'email_reminded_at'     => 'datetime',
        'push_reminded_at'      => 'datetime',
        'remind_before_minutes' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $schedule) {
            if ($schedule->scheduled_date && $schedule->scheduled_time) {
                $dateStr = $schedule->scheduled_date instanceof Carbon
                    ? $schedule->scheduled_date->format('Y-m-d')
                    : Carbon::parse($schedule->scheduled_date)->format('Y-m-d');
                $timeStr = Carbon::parse($schedule->scheduled_time)->format('H:i:s');
                $schedule->scheduled_time = $timeStr;
                $schedule->scheduled_at = Carbon::parse("{$dateStr} {$timeStr}");
            }

            if ($schedule->status === 'completed' && !$schedule->completed_at) {
                $schedule->completed_at = now();
            } elseif ($schedule->status !== 'completed' && $schedule->isDirty('status')) {
                $schedule->completed_at = null;
            }
        });
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'pending')->where('scheduled_at', '<', now());
    }

    public function scopeToday($query)
    {
        return $query->whereDate('scheduled_date', today());
    }

    public function scopeUpcoming($query)
    {
        return $query->where('status', 'pending')->where('scheduled_at', '>=', now());
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'pending' && $this->scheduled_at && $this->scheduled_at->isPast();
    }

    public function getIsDueSoonAttribute(): bool
    {
        if ($this->status !== 'pending' || !$this->scheduled_at || $this->scheduled_at->isPast()) {
            return false;
        }
        $window = max(5, (int) $this->remind_before_minutes);
        return now()->diffInMinutes($this->scheduled_at, false) <= $window;
    }

    public function getFormattedTimeAttribute(): string
    {
        if (!$this->scheduled_time) {
            return '';
        }
        return Carbon::parse($this->scheduled_time)->format('h:i A');
    }

    public function getFormattedDateAttribute(): string
    {
        if (!$this->scheduled_date) {
            return '';
        }
        return Carbon::parse($this->scheduled_date)->format('M d, Y');
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        $phone = $this->lead?->primary_phone ?? '';
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 10 && preg_match('/^[6-9]/', $digits)) {
            return 'https://wa.me/91' . $digits;
        }
        if (str_starts_with($digits, '91') && strlen($digits) === 12) {
            return 'https://wa.me/' . $digits;
        }
        if (str_starts_with($digits, '0') && strlen($digits) === 11 && preg_match('/^0[6-9]/', $digits)) {
            return 'https://wa.me/91' . substr($digits, 1);
        }
        return null;
    }

    public function getTelHrefAttribute(): ?string
    {
        $phone = $this->lead?->primary_phone ?? '';
        return $phone ? 'tel:' . preg_replace('/[^\d+]/', '', $phone) : null;
    }
}
