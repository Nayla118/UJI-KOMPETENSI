Travelo — {{ __('travelo.emails.refund.title') }}

{{ __('travelo.emails.refund.greeting', ['name' => $travellerName]) }}

{{ __('travelo.emails.refund.amount_label') }}: {{ $refundAmount }}

{{ __('travelo.emails.fields.reference') }}: {{ $bookingReference }}
{{ __('travelo.emails.fields.trip') }}: {{ $tripTitle }}
@if ($visitDate)
{{ __('travelo.emails.fields.visit_date') }}: {{ $visitDate }}
@endif
@if ($refundReference)
{{ __('travelo.emails.refund.reference') }}: {{ $refundReference }}
@endif
@if ($refundedAt)
{{ __('travelo.emails.refund.sent_at') }}: {{ $refundedAt }}
@endif

{{ __('travelo.emails.refund.delivery_note') }}

{{ __('travelo.emails.refund.closing') }}

{{ __('travelo.emails.footer', ['year' => date('Y')]) }}
