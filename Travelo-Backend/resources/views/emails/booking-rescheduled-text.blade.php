Travelo — {{ __('travelo.emails.reschedule.title') }}

{{ __('travelo.emails.reschedule.greeting', ['name' => $travellerName]) }}

{{ __('travelo.emails.fields.reference') }}: {{ $reference }}
{{ __('travelo.emails.fields.trip') }}: {{ $tripTitle }}
@if ($destination)
{{ __('travelo.emails.fields.destination') }}: {{ $destination }}
@endif
{{ __('travelo.emails.reschedule.previous_date') }}: {{ $oldDate ?? '-' }}
{{ __('travelo.emails.reschedule.new_date') }}: {{ $newDate ?? '-' }}
{{ __('travelo.emails.fields.travellers') }}: {{ $peopleCount }}

{{ __('travelo.emails.reschedule.ticket_reissued') }}
@if ($adminNote)

{{ __('travelo.emails.reschedule.admin_note') }} {{ $adminNote }}
@endif

{{ __('travelo.emails.reschedule.no_charge') }}

{{ __('travelo.emails.footer', ['year' => date('Y')]) }}
