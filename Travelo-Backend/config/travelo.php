<?php

/**
 * Travelo domain settings that must stay out of controller code.
 *
 * Identity documents are deliberately stored on the private `local` disk
 * (storage/app/private). They are never exposed through /storage.
 */
return [

    // Public app download link shown on the landing page. Leave empty until
    // the APK is hosted; the page then shows a "coming soon" chip instead of
    // a broken button.
    'app' => [
        'download_url' => env('TRAVELO_APP_DOWNLOAD_URL'),
    ],

    'privacy_policy_version' => env('TRAVELO_PRIVACY_VERSION', '2026-10-22'),

    'identity' => [
        // Private disk. Do not switch this to `public`.
        'disk' => env('TRAVELO_IDENTITY_DISK', 'local'),

        // 5 MB. Enforced server-side in addition to the client hint.
        'max_kb' => (int) env('TRAVELO_IDENTITY_MAX_KB', 5120),

        // Content-based validation (Laravel inspects the file, not the name).
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],

        // Documents are deleted this many days after the visit date. A daily
        // command (travelo:purge-identity-documents) enforces it.
        'retention_days' => (int) env('TRAVELO_IDENTITY_RETENTION_DAYS', 90),
    ],

    'ticket' => [
        // A ticket is valid for the whole visit date in this timezone.
        'timezone' => env('TRAVELO_TICKET_TIMEZONE', 'Asia/Jakarta'),
    ],

    'payment' => [
        // Every new booking gets payment_expires_at = now + this many minutes.
        // The scheduled travelo:expire-unpaid-bookings command releases the
        // seats once the deadline passes.
        'ttl_minutes' => (int) env('TRAVELO_PAYMENT_TTL_MINUTES', 60),

        // Best-effort call to Midtrans' expire endpoint for a pending
        // transaction. A network failure never blocks the local expiry.
        'expire_midtrans_transaction' => (bool) env('TRAVELO_EXPIRE_MIDTRANS', true),
    ],

    'reports' => [
        // Aggregated dashboard/report payloads are cached for a few minutes.
        // The cache key contains the date range and period, so different
        // filters never share an entry.
        'cache_ttl' => (int) env('TRAVELO_REPORTS_CACHE_TTL', 300),

        // Bounds the cost of one report request (one year by default).
        'max_range_days' => (int) env('TRAVELO_REPORTS_MAX_RANGE_DAYS', 366),
    ],

    'refund' => [
        // Cancellation refund policy, based on days before the visit date
        // (computed in TRAVELO_TICKET_TIMEZONE).
        //
        //  >= 3 days -> 100%
        //   < 3 days ->  50%
        //
        // Full money back needs at least three days' notice; later
        // cancellations still get half, so a traveller is never left with
        // nothing once the booking is paid.
        'tiers' => [
            [
                'min_days' => 3,
                'percentage' => 100,
                'label' => 'Full refund (3+ days before trip)',
            ],
            [
                'min_days' => 0,
                'percentage' => 50,
                'label' => 'Partial refund (less than 3 days before trip)',
            ],
        ],

        // Hard cap on cancellations per traveller per calendar year. Counts
        // submitted (pending) and approved cancellations; rejected requests do
        // not consume the quota. Set to 0 to disable the cap.
        'max_cancellations_per_year' => (int) env('TRAVELO_MAX_CANCELLATIONS_PER_YEAR', 3),

        // Travel credit is an alternative to a bank transfer: 100% of the
        // amount paid, valid for this many months, spendable on any package.
        'credit_valid_months' => (int) env('TRAVELO_CREDIT_VALID_MONTHS', 6),

        // Grace window: a cancellation requested within this many hours of the
        // payment being confirmed is refunded in full, regardless of the day
        // tiers above. This protects travellers who book a last-minute trip and
        // cancel almost immediately, where the tiers alone would pay 0%.
        // Set to 0 to disable the grace window.
        'grace_hours' => (int) env('TRAVELO_REFUND_GRACE_HOURS', 24),

        // When true, approved cancellations are refunded automatically via
        // Midtrans Refund API (queued job with idempotency key). When false
        // (default), refund stays manual: admin marks it refunded after the
        // money has actually been returned.
        'auto_refund' => (bool) env('TRAVELO_AUTO_REFUND', false),
    ],

    'reschedule' => [
        // A date change is free (no refund, no fee) but still needs admin
        // approval, because the new date must have free seats. These windows
        // are counted from the request date in TRAVELO_TICKET_TIMEZONE so a
        // traveller cannot move a trip to "tomorrow" after the gate crews have
        // planned their day.
        'min_days_before' => (int) env('TRAVELO_RESCHEDULE_MIN_DAYS', 2),

        // Rejects typos and unlimited far-future holds; the calendar is only
        // published this far ahead.
        'max_days_ahead' => (int) env('TRAVELO_RESCHEDULE_MAX_DAYS', 365),
    ],

    'email' => [
        // Traveller-facing transactional email: payment receipt, date change,
        // and refund confirmation. Queue-backed, so the payment webhook never
        // waits on an SMTP provider. Set false to silence all of them without
        // touching the mail driver.
        'notifications' => (bool) env('TRAVELO_EMAIL_NOTIFICATIONS', true),
    ],

    'legal' => [
        // Public pages: /terms and /privacy. Fill the business identity before
        // production — the pages fall back to the app name and the mail from
        // address when these are empty.
        'entity' => env('TRAVELO_LEGAL_ENTITY', ''),
        'email' => env('TRAVELO_LEGAL_EMAIL', ''),
        'address' => env('TRAVELO_LEGAL_ADDRESS', ''),

        // Effective date and version shown on the terms page. The privacy page
        // shows the same version stored with the traveller's consent.
        'terms_version' => env('TRAVELO_TERMS_VERSION', '2026-11-10'),
        'updated_at' => env('TRAVELO_LEGAL_UPDATED_AT', '2026-11-10'),
    ],
];
