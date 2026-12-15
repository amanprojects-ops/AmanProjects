<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'subject',
        'message',
        'read',
        'replied_at',
        'ip_address',
    ];

    protected $casts = [
        'read'       => 'boolean',
        'replied_at' => 'datetime',
    ];

    public function scopeUnread($query)
    {
        return $query->where('read', false);
    }

    public function getIsReadAttribute(): bool
    {
        return (bool) $this->read;
    }

    public function getIsRepliedAttribute(): bool
    {
        return $this->replied_at !== null;
    }
}
