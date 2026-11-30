@php
    $tz = config('app.timezone');
    $tzLabel = $tz === 'Asia/Jakarta' ? 'WIB' : $tz;

    $paidAt = \Carbon\Carbon::parse($invoice['paid_at'])->timezone($tz);
    $generatedAt = \Carbon\Carbon::parse($invoice['generated_at'])->timezone($tz);
    $visitDate = $invoice['visit_date']
        ? \Carbon\Carbon::parse($invoice['visit_date'])->locale('id')->translatedFormat('d F Y')
        : '—';

    $money = fn ($amount) => 'Rp '.number_format((float) $amount, 0, ',', '.');
    $destination = $invoice['tour_package']['destination'] ?? null;
    $destinationCity = $destination
        ? trim(($destination['city'] ?? '').', '.($destination['country'] ?? ''), ', ')
        : null;
    $destinationLabel = $destination
        ? trim(($destination['name'] ?? '').' — '.$destinationCity, ' —')
        : null;

    $bookingStatusLabel = match ($invoice['booking_status']) {
        'confirmed' => 'Terkonfirmasi',
        'cancelled' => 'Dibatalkan',
        'pending' => 'Menunggu konfirmasi',
        default => ucfirst((string) $invoice['booking_status']),
    };

    $ticketState = $ticket['state'];
    $isReady = $ticket['qr_svg'] !== null || ! empty($ticket['qr_image']);
    $ticketHeading = in_array($ticketState, ['pending_confirmation', 'cancelled'], true)
        ? 'Status tiket'
        : 'E-Tiket / QR Check-in';

    $statusLabel = match ($ticketState) {
        'ready' => 'Siap dipakai',
        'used' => 'Sudah digunakan',
        'expired' => 'Kedaluwarsa',
        'pending_confirmation' => 'Menunggu konfirmasi',
        'cancelled' => 'Dibatalkan',
        default => ucfirst($ticketState),
    };
    $statusTone = match ($ticketState) {
        'ready' => 'is-ready',
        'pending_confirmation' => 'is-pending',
        default => 'is-muted',
    };

    $peopleLabel = (int) $invoice['people_count'] === 1
        ? '1 orang'
        : $invoice['people_count'].' orang';

    $usedAt = $ticket['used_at']
        ? \Carbon\Carbon::parse($ticket['used_at'])->timezone($tz)->format('d M Y H:i')
        : null;

    $paymentTypeLabel = $invoice['payment_type']
        ? strtoupper(str_replace('_', ' ', (string) $invoice['payment_type']))
        : null;
    $showPaymentType = $paymentTypeLabel !== null
        && strcasecmp($paymentTypeLabel, (string) $invoice['payment_method']) !== 0;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Invoice {{ $invoice['invoice_number'] }}</title>
    <style>
        :root {
            color-scheme: light;
            --ink: #2e2029;
            --plum: #7c3a55;
            --rose: #a95372;
            --gold: #b4884b;
            --muted: #7c6873;
            --line: #eadfe2;
            --paper: #ffffff;
            --green: #3f7a5e;
            --amber: #a9762c;
        }
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            padding: 40px 18px 56px;
            background:
                radial-gradient(circle at 12% 0%, #f8e9ee 0, transparent 42%),
                radial-gradient(circle at 100% 18%, #f8efe1 0, transparent 38%),
                #f3ece7;
            color: var(--ink);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            font-size: 13.5px;
            line-height: 1.55;
        }

        .sheet {
            max-width: 780px;
            margin: 0 auto;
            background: var(--paper);
            border: 1px solid rgba(124, 58, 85, 0.12);
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 30px 70px -32px rgba(62, 38, 52, 0.45);
        }
        .sheet::before {
            content: "";
            display: block;
            height: 5px;
            background: linear-gradient(90deg, #7c3a55, #a95372 52%, #c39a5f);
        }

        /* ---------- masthead ---------- */
        .masthead {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 28px;
            padding: 26px 40px 22px;
        }
        .brand {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 30px;
            line-height: 1;
            letter-spacing: 0.2em;
            font-weight: 600;
            color: var(--plum);
        }
        .brand small {
            display: block;
            margin-top: 9px;
            font-family: inherit;
            font-size: 8px;
            line-height: 1;
            letter-spacing: 0.34em;
            color: var(--gold);
            font-weight: 600;
        }
        .doc { text-align: right; }
        .doc-kicker {
            display: block;
            font-size: 9.5px;
            letter-spacing: 0.38em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .doc-number {
            display: block;
            margin-top: 5px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 12.5px;
            letter-spacing: 0.06em;
            color: var(--ink);
        }
        .badge-paid {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 9px;
            padding: 4px 11px;
            border-radius: 999px;
            background: #eef6f1;
            border: 1px solid #cfe4d9;
            color: #2f6a50;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }
        .badge-paid::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--green);
        }

        /* ---------- ticket pass ---------- */
        .pass {
            position: relative;
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 26px;
            align-items: center;
            padding: 24px 40px 26px;
            background: linear-gradient(135deg, #fffdfb 0%, #fbf2f1 52%, #f7ece3 100%);
            border-top: 1px solid var(--line);
            border-bottom: 1px dashed #cba9b3;
        }
        .pass::before,
        .pass::after {
            content: "";
            position: absolute;
            bottom: -11px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            background: #f3ece7;
            z-index: 2;
        }
        .pass::before { left: -11px; }
        .pass::after { right: -11px; }

        .pass-main { min-width: 0; }
        .pass-top {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .eyebrow {
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.14em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .pill::before {
            content: "";
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: currentColor;
        }
        .pill.is-ready {
            background: #edf6f0;
            border: 1px solid #cfe4d9;
            color: #2f6a50;
        }
        .pill.is-pending {
            background: #fbf2e4;
            border: 1px solid #ecdcbf;
            color: var(--amber);
        }
        .pill.is-muted {
            background: #f1edef;
            border: 1px solid #e2d8dd;
            color: #7c6873;
        }

        .pass-date { margin-top: 14px; }
        .pass-date span {
            display: block;
            font-size: 8.5px;
            letter-spacing: 0.26em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .pass-date strong {
            display: block;
            margin-top: 2px;
            font-family: Georgia, "Times New Roman", serif;
            font-size: 36px;
            line-height: 1.05;
            font-weight: 600;
            letter-spacing: 0.01em;
            color: var(--plum);
        }

        .pass-ref {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 12px;
            flex-wrap: wrap;
        }
        .ref-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 16px;
            font-weight: 700;
            letter-spacing: 0.14em;
            color: var(--ink);
            background: #ffffff;
            border: 1px solid var(--line);
            border-radius: 7px;
            padding: 3px 9px;
        }
        .pass-sep {
            width: 4px;
            height: 4px;
            border-radius: 50%;
            background: #c9b3ba;
        }
        .pass-people {
            font-size: 12.5px;
            font-weight: 600;
            color: var(--muted);
        }

        .pass-dest {
            margin-top: 12px;
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
        }
        .pass-sub {
            font-size: 11.5px;
            color: var(--muted);
        }

        .chips {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
            margin-top: 12px;
        }
        .chip {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 6px;
            background: rgba(255, 255, 255, 0.72);
            border: 1px solid var(--line);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #6b5561;
        }
        .chip.is-quiet {
            background: transparent;
            border-style: dashed;
            color: #8a7580;
        }

        .pass-side {
            align-self: stretch;
            display: flex;
            align-items: center;
            justify-content: center;
            padding-left: 26px;
            border-left: 1px dashed #c9a9b3;
        }
        .qr-wrap { text-align: center; }
        .scan-label {
            display: block;
            font-size: 8.5px;
            font-weight: 700;
            letter-spacing: 0.28em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .qr {
            display: inline-block;
            margin-top: 9px;
            padding: 9px;
            background: #ffffff;
            border: 1px solid #e7dadf;
            border-radius: 11px;
            box-shadow: 0 8px 18px -14px rgba(80, 45, 60, 0.5);
            line-height: 0;
        }
        .qr svg,
        .qr img {
            display: block;
            width: 196px;
            height: 196px;
        }

        .qr svg {
            shape-rendering: crispEdges;
        }
        .fallback-label {
            display: block;
            margin-top: 9px;
            font-size: 8px;
            letter-spacing: 0.24em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .fallback-code {
            display: block;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.14em;
            color: var(--ink);
        }

        .stamp {
            width: 196px;
            height: 196px;
            margin-top: 9px;
            padding: 16px;
            border: 1px dashed #cba9b3;
            border-radius: 11px;
            background: repeating-linear-gradient(135deg, #f7f1f2 0 10px, #f2e9ec 10px 20px);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-align: center;
            color: #7c6873;
        }
        .stamp-kicker {
            font-size: 8px;
            letter-spacing: 0.26em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .stamp strong {
            font-family: Georgia, "Times New Roman", serif;
            font-size: 17px;
            line-height: 1.3;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #8a5568;
        }
        .stamp-ref {
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.12em;
            color: var(--ink);
        }

        .pass-note {
            grid-column: 1 / -1;
            margin: 2px 0 0;
            padding-top: 12px;
            border-top: 1px solid rgba(124, 58, 85, 0.1);
            font-size: 11px;
            color: #6b5561;
        }
        .pass-note p { margin: 0 0 3px; }
        .pass-note p:last-child { margin-bottom: 0; }
        .pass-note .warn { color: var(--rose); font-weight: 600; }

        /* ---------- invoice body ---------- */
        .invoice-body { padding: 30px 40px 26px; }
        .section-head {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 16px;
        }
        .section-head h2 {
            margin: 0;
            font-size: 9.5px;
            font-weight: 700;
            letter-spacing: 0.3em;
            text-transform: uppercase;
            color: var(--muted);
            white-space: nowrap;
        }
        .section-head span {
            flex: 1;
            height: 1px;
            background: var(--line);
        }

        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px 28px;
            margin-bottom: 22px;
        }
        .meta-grid .cell span {
            display: block;
            font-size: 8.5px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            color: var(--muted);
        }
        .meta-grid .cell strong {
            display: block;
            margin-top: 3px;
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
        }

        table { width: 100%; border-collapse: collapse; }
        thead th {
            padding: 0 8px 9px;
            border-bottom: 1px solid var(--line);
            font-size: 8.5px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
            text-align: left;
            color: var(--muted);
        }
        thead th.num { text-align: right; }
        tbody td {
            padding: 13px 8px;
            border-bottom: 1px solid #f3eaed;
            vertical-align: top;
        }
        tbody td.num {
            text-align: right;
            white-space: nowrap;
        }
        .item-title {
            font-size: 13.5px;
            font-weight: 700;
            color: var(--ink);
        }
        .item-sub {
            margin-top: 2px;
            font-size: 11px;
            color: var(--muted);
        }

        .bottom-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 300px;
            gap: 24px;
            align-items: start;
            margin-top: 20px;
        }
        .payment-card {
            position: relative;
            overflow: hidden;
            padding: 16px 18px;
            border-radius: 13px;
            background: linear-gradient(135deg, #4a2a3a, #7c3a55 70%, #96506b);
            color: #ffffff;
        }
        .payment-card::after {
            content: "";
            position: absolute;
            right: -40px;
            top: -40px;
            width: 120px;
            height: 120px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.16);
        }
        .payment-card .label {
            display: block;
            font-size: 8px;
            letter-spacing: 0.26em;
            text-transform: uppercase;
            color: rgba(255, 255, 255, 0.62);
        }
        .payment-card .value {
            margin-top: 4px;
            font-size: 15px;
            font-weight: 700;
        }
        .payment-card .meta {
            margin-top: 10px;
            font-size: 10px;
            letter-spacing: 0.04em;
            color: rgba(255, 255, 255, 0.7);
        }
        .payment-card .badge-paid {
            margin-top: 10px;
            background: rgba(255, 255, 255, 0.12);
            border-color: rgba(255, 255, 255, 0.22);
            color: #ffffff;
        }
        .payment-card .badge-paid::before { background: #8fd5b2; }

        .totals { width: 100%; }
        .totals .row {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 5px 0;
            font-size: 12.5px;
            color: #5c4a55;
        }
        .totals .row .label { color: var(--muted); }
        .totals .row.discount { color: var(--green); }
        .totals .row.grand {
            margin-top: 6px;
            padding-top: 11px;
            border-top: 2px solid var(--plum);
            font-size: 17px;
            font-weight: 700;
            color: var(--plum);
        }
        .totals .row.grand .label {
            color: var(--plum);
            font-weight: 700;
        }

        /* ---------- footer ---------- */
        .doc-footer {
            display: flex;
            justify-content: space-between;
            gap: 26px;
            padding: 20px 40px 24px;
            background: linear-gradient(180deg, #fbf7f3, #f8f1ec);
            border-top: 1px solid var(--line);
        }
        .doc-footer .fine {
            max-width: 430px;
            font-size: 10.5px;
            line-height: 1.6;
            color: #7c6873;
        }
        .doc-footer .fine strong {
            display: block;
            margin-bottom: 4px;
            font-size: 11px;
            letter-spacing: 0.02em;
            color: var(--ink);
        }
        .doc-footer .fine p { margin: 0 0 6px; }
        .doc-footer .fine p:last-child { margin-bottom: 0; }
        .doc-footer .warn { color: var(--rose); font-weight: 600; }

        .download-stamp {
            flex: 0 0 auto;
            text-align: right;
            font-size: 9.5px;
            color: var(--muted);
        }
        .download-stamp span {
            display: block;
            font-size: 8px;
            letter-spacing: 0.22em;
            text-transform: uppercase;
        }
        .download-stamp strong {
            display: block;
            margin: 3px 0 8px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 10.5px;
            letter-spacing: 0.03em;
            color: var(--ink);
        }
        .download-stamp .offline {
            display: inline-block;
            padding: 3px 8px;
            border: 1px dashed #c9a9b3;
            border-radius: 5px;
            font-size: 7.5px;
            letter-spacing: 0.18em;
            color: var(--muted);
        }

        .actions {
            max-width: 780px;
            margin: 16px auto 0;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }
        .actions button {
            border: 0;
            border-radius: 999px;
            padding: 11px 22px;
            background: linear-gradient(135deg, #7c3a55, #a95372);
            color: #ffffff;
            font-size: 12.5px;
            font-weight: 600;
            letter-spacing: 0.04em;
            cursor: pointer;
            box-shadow: 0 12px 24px -12px rgba(124, 58, 85, 0.6);
        }
        .actions button:hover { filter: brightness(1.06); }

        @media print {
            @page { size: A4; margin: 11mm; }
            html, body { background: #ffffff; }
            body { padding: 0; }
            .sheet {
                max-width: none;
                border: 0;
                border-radius: 0;
                box-shadow: none;
                overflow: visible;
            }
            .sheet::before { display: none; }
            .actions { display: none; }
            .pass::before, .pass::after { background: #ffffff; }
            .pass, .payment-card, .doc-footer { break-inside: avoid; }
            * {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            /* Compact print scale so the document fits one A4 page. */
            .masthead { padding: 14px 32px 12px; }
            .brand { font-size: 26px; }
            .pass { gap: 20px; padding: 16px 32px 18px; }
            .qr { padding: 7px; }
            .qr svg, .qr img { width: 170px; height: 170px; }
            .stamp { width: 170px; height: 170px; }
            .pass-date { margin-top: 9px; }
            .pass-date strong { font-size: 30px; }
            .pass-ref { margin-top: 8px; }
            .pass-dest { margin-top: 8px; }
            .chips { margin-top: 8px; }
            .pass-note { padding-top: 8px; }
            .invoice-body { padding: 16px 32px 14px; }
            .meta-grid { gap: 9px 24px; margin-bottom: 13px; }
            thead th { padding-bottom: 6px; }
            tbody td { padding: 9px 8px; }
            .bottom-grid { margin-top: 13px; }
            .payment-card { padding: 12px 16px; }
            .doc-footer { padding: 12px 32px 14px; }
        }

        @media (max-width: 640px) {
            body { padding: 18px 10px 30px; }
            .masthead { padding: 22px 22px 18px; gap: 16px; }
            .brand { font-size: 24px; }
            .doc-number { font-size: 11px; }
            .pass {
                grid-template-columns: 1fr;
                padding: 22px;
            }
            .pass-side {
                border-left: 0;
                border-top: 1px dashed #c9a9b3;
                padding: 20px 0 0;
                justify-self: stretch;
            }
            .qr svg, .qr img { width: 180px; height: 180px; }
            .stamp {
                width: 180px;
                height: 180px;
                margin-left: auto;
                margin-right: auto;
            }
            .pass-date strong { font-size: 30px; }
            .invoice-body { padding: 24px 22px; }
            .meta-grid { gap: 12px 18px; }
            .bottom-grid { grid-template-columns: 1fr; gap: 18px; }
            .doc-footer { flex-direction: column; padding: 20px 22px; }
            .download-stamp { text-align: left; }
            .doc-footer .fine { max-width: none; }
            .actions { max-width: none; }
            .actions button { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="masthead">
            <div class="brand">
                TRAVELO
                <small>EXPLORE WITH CONFIDENCE</small>
            </div>
            <div class="doc">
                <span class="doc-kicker">Invoice</span>
                <span class="doc-number">{{ $invoice['invoice_number'] }}</span>
                <span class="badge-paid">{{ $invoice['payment_status'] === 'paid' ? 'Lunas' : ucfirst($invoice['payment_status']) }}</span>
            </div>
        </div>

        {{-- Boarding-pass style ticket: the QR is the first thing a traveller
             sees, because at the gate that is the only thing they need. --}}
        <section class="pass">
            <div class="pass-main">
                <div class="pass-top">
                    <span class="eyebrow">{{ $ticketHeading }}</span>
                    <span class="pill {{ $statusTone }}">{{ $statusLabel }}</span>
                </div>

                <div class="pass-date">
                    <span>Tanggal kunjungan</span>
                    <strong>{{ $visitDate }}</strong>
                </div>

                <div class="pass-ref">
                    <span class="ref-code">{{ $ticket['reference'] }}</span>
                    <span class="pass-sep" aria-hidden="true"></span>
                    <span class="pass-people">{{ $peopleLabel }}</span>
                </div>

                <div class="pass-dest">{{ $invoice['tour_package']['title'] ?: 'Paket wisata' }}</div>
                @if ($destinationLabel)
                    <div class="pass-sub">{{ $destinationLabel }}</div>
                @endif
                @php($tripInfo = $invoice['trip_info'] ?? [])
                @if (! empty($tripInfo['visit_time']))
                    <div class="pass-sub">Jam kunjungan: <strong>{{ $tripInfo['visit_time'] }}</strong></div>
                @endif
                @if (! empty($tripInfo['meeting_point']))
                    <div class="pass-sub">Titik kumpul: <strong>{{ $tripInfo['meeting_point'] }}</strong></div>
                @endif
                @if (! empty($tripInfo['operator_name']) || ! empty($tripInfo['operator_phone']))
                    <div class="pass-sub">Operator: <strong>{{ trim(($tripInfo['operator_name'] ?? '').(! empty($tripInfo['operator_phone']) ? ' · '.$tripInfo['operator_phone'] : ''), ' ·') }}</strong></div>
                @endif

                <div class="chips">
                    @if ($isReady)
                        <span class="chip">Berlaku sekali</span>
                    @endif
                    <span class="chip is-quiet">Tiket v{{ $ticket['version'] }}</span>
                    <span class="chip is-quiet">Booking #{{ $invoice['booking_id'] }}</span>
                </div>
            </div>

            <div class="pass-side">
                @if ($isReady)
                    <div class="qr-wrap">
                        <span class="scan-label">Scan di gerbang</span>
                        <div
                            class="qr"
                            data-ticket-token="{{ $ticket['token'] }}"
                            role="img"
                            aria-label="QR e-tiket {{ $ticket['reference'] }}"
                        >@if (! empty($ticket['qr_image']))<img src="{{ $ticket['qr_image'] }}" width="196" height="196" alt="QR e-tiket {{ $ticket['reference'] }}">@else{!! $ticket['qr_svg'] !!}@endif</div>
                        <span class="fallback-label">Kode cadangan</span>
                        <strong class="fallback-code">{{ $ticket['manual_code'] }}</strong>
                    </div>
                @else
                    <div class="qr-wrap">
                        <span class="scan-label">{{ $isReady ? 'Scan di gerbang' : 'Status tiket' }}</span>
                        <div class="stamp">
                            <span class="stamp-kicker">Kode tiket</span>
                            <strong>{{ $statusLabel }}</strong>
                            <span class="stamp-ref">{{ $ticket['reference'] }}</span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pass-note">
                @if ($isReady)
                    <p>Tunjukkan QR ini di gerbang masuk. Screenshot halaman ini juga bisa dipakai — tidak perlu membuka aplikasi.</p>
                    <p>QR hanya berlaku pada <strong>{{ $visitDate }}</strong> dan hanya bisa dipakai sekali.</p>
                    <p>Jika QR tidak terbaca, petugas bisa mengetik kode cadangan <strong>{{ $ticket['manual_code'] }}</strong> di scanner.</p>
                    <p class="warn">Jangan bagikan screenshot ini. Siapa pun yang memegang QR dapat memakainya.</p>
                @elseif ($ticketState === 'used')
                    <p>Tiket ini sudah digunakan{{ $usedAt ? ' pada '.$usedAt : '' }} dan tidak bisa dipakai lagi.</p>
                    <p>Hubungi admin bila kamu memerlukan bantuan.</p>
                @elseif ($ticketState === 'expired')
                    <p>Masa berlaku tiket berakhir pada <strong>{{ $visitDate }}</strong>.</p>
                    <p>Hubungi admin bila kamu memerlukan bantuan.</p>
                @elseif ($ticketState === 'pending_confirmation')
                    <p>Pembayaran sudah diterima, tetapi booking belum dikonfirmasi admin.</p>
                    <p class="warn">QR baru aktif setelah booking dikonfirmasi. Unduh ulang invoice ini setelahnya.</p>
                @else
                    <p>Booking ini dibatalkan, sehingga tiket tidak berlaku dan tidak bisa dipakai.</p>
                    <p>Hubungi admin bila kamu memerlukan bantuan.</p>
                @endif
            </div>
        </section>

        <section class="invoice-body">
            <div class="section-head">
                <h2>Rincian pembayaran</h2>
                <span aria-hidden="true"></span>
            </div>

            <div class="meta-grid">
                <div class="cell">
                    <span>Nama pemesan</span>
                    <strong>{{ $invoice['customer_name'] ?: '—' }}</strong>
                </div>
                <div class="cell">
                    <span>Booking</span>
                    <strong>#{{ $invoice['booking_id'] }}</strong>
                </div>
                <div class="cell">
                    <span>Tanggal bayar</span>
                    <strong>{{ $paidAt->format('d M Y H:i') }} {{ $tzLabel }}</strong>
                </div>
                <div class="cell">
                    <span>Status booking</span>
                    <strong>{{ $bookingStatusLabel }}</strong>
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Deskripsi</th>
                        <th>Jumlah</th>
                        <th class="num">Harga</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice['travellers'] as $line)
                        <tr>
                            <td>
                                <div class="item-title">{{ $invoice['tour_package']['title'] ?: 'Paket wisata' }} — {{ $line['label'] }}</div>
                                @if ($destinationLabel)
                                    <div class="item-sub">{{ $destinationLabel }}</div>
                                @endif
                            </td>
                            <td>{{ $line['count'] }} x {{ $money($line['unit_price']) }}</td>
                            <td class="num">{{ $money($line['amount']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td>
                                <div class="item-title">{{ $invoice['tour_package']['title'] ?: 'Paket wisata' }}</div>
                                @if ($destinationLabel)
                                    <div class="item-sub">{{ $destinationLabel }}</div>
                                @endif
                            </td>
                            <td>{{ $peopleLabel }}</td>
                            <td class="num">{{ $money($invoice['subtotal_amount']) }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            <div class="bottom-grid">
                <div class="payment-card">
                    <span class="label">Metode pembayaran</span>
                    <div class="value">{{ $invoice['payment_method'] ?: '—' }}</div>
                    <span class="badge-paid">{{ $invoice['payment_status'] === 'paid' ? 'Lunas' : ucfirst($invoice['payment_status']) }}</span>
                    @if ($showPaymentType)
                        <div class="meta">{{ $paymentTypeLabel }}</div>
                    @endif
                </div>

                <div class="totals">
                    <div class="row">
                        <span class="label">Subtotal</span>
                        <span>{{ $money($invoice['subtotal_amount']) }}</span>
                    </div>
                    @if ($invoice['discount_amount'] > 0)
                        <div class="row discount">
                            <span class="label">
                                Diskon
                                @if ($invoice['promo_code'])
                                    ({{ $invoice['promo_code'] }})
                                @endif
                            </span>
                            <span>-{{ $money($invoice['discount_amount']) }}</span>
                        </div>
                    @endif
                    <div class="row grand">
                        <span class="label">Total dibayar</span>
                        <span>{{ $money($invoice['total_amount']) }}</span>
                    </div>
                </div>
            </div>
        </section>

        <footer class="doc-footer">
            <div class="fine">
                <strong>Terima kasih telah memilih Travelo.</strong>
                <p>Invoice ini dibuat otomatis oleh sistem Travelo setelah pembayaran terkonfirmasi. Nomor identitas pengunjung tidak ditampilkan pada dokumen ini. Simpan invoice sebagai bukti pembayaran yang sah.</p>
                @if ($isReady)
                    <p class="warn">QR pada dokumen ini bersifat rahasia — jangan dibagikan ke siapa pun.</p>
                @endif
                <p>Butuh bantuan? Hubungi admin Travelo melalui aplikasi.</p>
            </div>

            <div class="download-stamp">
                <span>Diunduh</span>
                <strong>{{ $generatedAt->format('d M Y H:i') }} {{ $tzLabel }}</strong>
                <span class="offline">Salinan offline</span>
            </div>
        </footer>
    </div>

    <div class="actions">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>
</body>
</html>
