<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A request to be told when a full (or closed) date frees enough seats.
 *
 * The entry is intentionally lightweight: it never holds capacity and never
 * creates a booking. A scheduled sweep notifies waiting travellers, and the
 * traveller still books normally (first come, first served).
 */
class WaitlistEntry extends Model
{
    public const STATUS_WAITING = 'waiting';

    public const STATUS_NOTIFIED = 'notified';

    public const STATUS_CONVERTED = 'converted';

    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'tour_package_id',
        'user_id',
        'date',
        'people_count',
        'status',
        'notified_at',
    ];

    protected $casts = [
        'date' => 'date:Y-m-d',
        'people_count' => 'integer',
        'notified_at' => 'datetime',
    ];

    public function tourPackage(): BelongsTo
    {
        return $this->belongsTo(TourPackage::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
