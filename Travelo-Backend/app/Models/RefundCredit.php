<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Travel credit issued instead of a bank transfer.
 *
 * Credit is worth 100% of what the traveller paid (no day-based tier), is valid
 * for `travelo.refund.credit_valid_months` months, and can be spent on any
 * package. Each row keeps its own remaining balance so partial spending is
 * possible.
 */
class RefundCredit extends Model
{
    public const STATUS_ACTIVE = 'active';

    public const STATUS_USED = 'used';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'booking_id',
        'change_request_id',
        'code',
        'amount',
        'remaining_amount',
        'status',
        'expires_at',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'expires_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function changeRequest(): BelongsTo
    {
        return $this->belongsTo(BookingChangeRequest::class);
    }
}
