<x-emails.layout
    :title="__('travelo.emails.booking_paid.title')"
    :preheader="__('travelo.emails.booking_paid.preheader', ['reference' => $reference])"
    :headline="__('travelo.emails.booking_paid.title')"
    :eyebrow="__('travelo.emails.booking_paid.eyebrow')"
>
    <p style="margin:0 0 16px;">
        {{ __('travelo.emails.booking_paid.greeting', ['name' => $travellerName]) }}
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAF3F5;border:1px solid #E7D9DF;border-radius:16px;padding:16px 18px;margin:0 0 18px;">
        <tr>
            <td style="padding:0 18px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.reference'), 'value' => $reference])
                    @if ($invoiceNumber)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.invoice'), 'value' => $invoiceNumber])
                    @endif
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.trip'), 'value' => $tripTitle])
                    @if ($destination)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.destination'), 'value' => $destination])
                    @endif
                    @if ($visitDate)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.visit_date'), 'value' => $visitDate])
                    @endif
                    @if ($visitTime)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.visit_time'), 'value' => $visitTime])
                    @endif
                    @if ($meetingPoint)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.meeting_point'), 'value' => $meetingPoint])
                    @endif
                    @if ($operatorName || $operatorPhone)
                        @include('emails.partials.row', [
                            'label' => __('travelo.emails.fields.operator'),
                            'value' => trim(($operatorName ?? '').($operatorPhone ? ' · '.$operatorPhone : ''), ' ·'),
                        ])
                    @endif
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.travellers'), 'value' => $peopleCount])
                    @if ($paymentMethod)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.payment_method'), 'value' => ucfirst(str_replace('_', ' ', $paymentMethod))])
                    @endif
                    @if ($paidAt)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.paid_at'), 'value' => $paidAt])
                    @endif
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding:14px 18px 0;border-top:1px solid #E7D9DF;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td style="color:#A95372;font-size:14px;font-weight:800;">{{ __('travelo.emails.fields.total_paid') }}</td>
                        <td style="color:#A95372;font-size:18px;font-weight:800;text-align:right;">{{ $totalPaid }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 10px;font-weight:700;color:#493747;">
        {{ __('travelo.emails.booking_paid.next_step_title') }}
    </p>
    <p style="margin:0 0 12px;color:#6E5A68;">
        {{ __('travelo.emails.booking_paid.ticket_info') }}
    </p>

    @if ($documentsPending)
        <p style="margin:0 0 12px;background:#FDF3E7;border:1px solid #EBD6BF;border-radius:12px;padding:12px 14px;color:#8F5F36;font-size:13px;">
            {{ __('travelo.emails.booking_paid.documents_pending') }}
        </p>
    @endif

    <p style="margin:0;color:#6E5A68;">
        {{ __('travelo.emails.booking_paid.thanks') }}
    </p>
</x-emails.layout>
