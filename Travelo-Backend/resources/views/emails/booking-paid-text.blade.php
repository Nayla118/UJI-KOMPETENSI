Travelo — {{ __('travelo.emails.booking_paid.title') }}

{{ __('travelo.emails.booking_paid.greeting', ['name' => $travellerName]) }}

{{ __('travelo.emails.fields.reference') }}: {{ $reference }}
@if ($invoiceNumber)
{{ __('travelo.emails.fields.invoice') }}: {{ $invoiceNumber }}
@endif
{{ __('travelo.emails.fields.trip') }}: {{ $tripTitle }}
@if ($destination)
{{ __('travelo.emails.fields.destination') }}: {{ $destination }}
@endif
@if ($visitDate)
{{ __('travelo.emails.fields.visit_date') }}: {{ $visitDate }}
@endif
@if ($visitTime)
{{ __('travelo.emails.fields.visit_time') }}: {{ $visitTime }}
@endif
@if ($meetingPoint)
{{ __('travelo.emails.fields.meeting_point') }}: {{ $meetingPoint }}
@endif
@if ($operatorName || $operatorPhone)
{{ __('travelo.emails.fields.operator') }}: {{ trim(($operatorName ?? '').($operatorPhone ? ' · '.$operatorPhone : ''), ' ·') }}
@endif
{{ __('travelo.emails.fields.travellers') }}: {{ $peopleCount }}
@if ($paymentMethod)
{{ __('travelo.emails.fields.payment_method') }}: {{ ucfirst(str_replace('_', ' ', $paymentMethod)) }}
@endif
@if ($paidAt)
{{ __('travelo.emails.fields.paid_at') }}: {{ $paidAt }}
@endif
{{ __('travelo.emails.fields.total_paid') }}: {{ $totalPaid }}

{{ __('travelo.emails.booking_paid.next_step_title') }}
{{ __('travelo.emails.booking_paid.ticket_info') }}
@if ($documentsPending)

{{ __('travelo.emails.booking_paid.documents_pending') }}
@endif

{{ __('travelo.emails.booking_paid.thanks') }}

{{ __('travelo.emails.footer', ['year' => date('Y')]) }}
