<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContactMessage extends Model
{
    public const TYPES = ['contact', 'complaint', 'report'];

    public const STATUSES = ['new', 'open', 'resolved', 'spam'];

    protected $fillable = [
        'type', 'status', 'user_id', 'listing_id', 'name', 'email', 'phone',
        'subject', 'message', 'locale', 'ip_hash', 'admin_note', 'handled_at',
    ];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class)->withTrashed();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
