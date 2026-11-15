@extends('layouts.admin')

@section('title', 'Ticket scanner | Travelo Admin')

@section('content')
    @include('partials.ticket-scanner', [
        'heading' => 'Scan ticket',
        'description' => 'Scan the signed QR code from the traveller’s Travelo e-ticket, or type the backup code printed under the QR (for example TRV-000123-9F3A) when the camera is unavailable. A ticket is redeemed exactly once and only on its visit date; scanning it again will report that it has already been used.',
        'isAdmin' => $isAdmin,
        'isGateStaff' => $isGateStaff,
        'destinations' => $destinations,
        'redeemRoute' => 'admin.tickets.redeem',
        'secureScannerPath' => '/admin/scanner',
    ])
@endsection
