<x-emails.layout
    :title="__('travelo.emails.refund.title')"
    :preheader="__('travelo.emails.refund.preheader', ['amount' => $refundAmount])"
    :headline="__('travelo.emails.refund.title')"
    :eyebrow="__('travelo.emails.refund.eyebrow')"
>
    <p style="margin:0 0 16px;">
        {{ __('travelo.emails.refund.greeting', ['name' => $travellerName]) }}
    </p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EAF3EE;border:1px solid #CBDED3;border-radius:16px;margin:0 0 18px;">
        <tr>
            <td style="padding:18px;text-align:center;">
                <p style="margin:0 0 4px;color:#4F7D66;font-size:12px;font-weight:700;letter-spacing:1.2px;text-transform:uppercase;">
                    {{ __('travelo.emails.refund.amount_label') }}
                </p>
                <p style="margin:0;color:#2F5A47;font-family:'Nunito',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;font-size:30px;font-weight:800;">
                    {{ $refundAmount }}
                </p>
            </td>
        </tr>
    </table>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#FAF3F5;border:1px solid #E7D9DF;border-radius:16px;margin:0 0 18px;">
        <tr>
            <td style="padding:16px 18px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.reference'), 'value' => $bookingReference])
                    @include('emails.partials.row', ['label' => __('travelo.emails.fields.trip'), 'value' => $tripTitle])
                    @if ($visitDate)
                        @include('emails.partials.row', ['label' => __('travelo.emails.fields.visit_date'), 'value' => $visitDate])
                    @endif
                    @if ($refundReference)
                        @include('emails.partials.row', ['label' => __('travelo.emails.refund.reference'), 'value' => $refundReference])
                    @endif
                    @if ($refundedAt)
                        @include('emails.partials.row', ['label' => __('travelo.emails.refund.sent_at'), 'value' => $refundedAt])
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <p style="margin:0 0 12px;color:#6E5A68;">
        {{ __('travelo.emails.refund.delivery_note') }}
    </p>

    <p style="margin:0;color:#6E5A68;">
        {{ __('travelo.emails.refund.closing') }}
    </p>
</x-emails.layout>
