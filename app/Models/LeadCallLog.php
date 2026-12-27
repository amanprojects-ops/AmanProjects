<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadCallLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'lead_id',
        'user_id',
        'direction',
        'label',
        'started_at',
        'duration_seconds',
        'remark',
        'next_callback_at',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'duration_seconds' => 'integer',
        'next_callback_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getFormattedDurationAttribute(): string
    {
        $sec = max(0, (int) $this->duration_seconds);
        if ($sec >= 3600) {
            $h = intdiv($sec, 3600);
            $m = intdiv($sec % 3600, 60);
            $s = $sec % 60;
            return sprintf('%dh %dm %ds', $h, $m, $s);
        }
        if ($sec >= 60) {
            return sprintf('%dm %ds', intdiv($sec, 60), $sec % 60);
        }
        return "{$sec}s";
    }
}
