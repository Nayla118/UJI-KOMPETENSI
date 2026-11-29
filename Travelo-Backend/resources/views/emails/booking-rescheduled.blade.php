<x-emails.layout
    :title="__('travelo.emails.reschedule.title')"
    :preheader="__('travelo.emails.reschedule.preheader', ['date' => $newDate ?? $oldDate])"
    :headline="__('travelo.emails.reschedule.title')"
    :eyebrow="__('travelo.emails.reschedule.eyebrow')"
>
    <p style="margin:0 0 16px;">
        {{ __('travelo.emails.reschedule.greeting', ['name' => $travellerName]) }}
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAF3F5;border:1px solid #E7D9DF;border-radius:16px;margin:0 0 18px;">
        <tr>
            <td style="padding:16px 18px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.reference'), 'value' => $reference])
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.trip'), 'value' => $tripTitle])
                    @if ($destination)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.destination'), 'value' => $destination])
                    @endif
                    @include('emails.partials.row', ['label' => __('travelo.emails.reschedule.previous_date'), 'value' => $oldDate ?? '—'])
                    @include('emails.partials.row', ['label' => __('travelo.emails.reschedule.new_date'), 'value' => $newDate ?? '—'])
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.travellers'), 'value' => $peopleCount])
                </table>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 12px;background:#EAF3EE;border:1px solid #CBDED3;border-radius:12px;padding:12px 14px;color:#4F7D66;font-size:13px;">
        {{ __('travelo.emails.reschedule.ticket_reissued') }}
    </p>

    @if ($adminNote)
        <p style="margin:0 0 12px;color:#6E5A68;font-size:13px;">
            <strong>{{ __('travelo.emails.reschedule.admin_note') }}</strong> {{ $adminNote }}
        </p>
    @endif

    <p style="margin:0;color:#6E5A68;">
        {{ __('travelo.emails.reschedule.no_charge') }}
    </p>
</x-emails.layout>
