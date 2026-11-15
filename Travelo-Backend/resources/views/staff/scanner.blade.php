@extends('layouts.staff')

@section('title', 'Scanner Tiket | Travelo Staff')

@section('content')
    @include('partials.ticket-scanner', [
        'heading' => 'Scan Tiket',
        'description' => 'Arahkan kamera ke QR code tiket Travelo. Tiket hanya dapat di-redeem satu kali pada tanggal kunjungannya. Cakupan daerah Anda: '.implode(', ', $regions).'.',
        'isAdmin' => false,
        'isGateStaff' => true,
        'destinations' => $destinationNames,
        'redeemRoute' => 'staff.tickets.redeem',
        'secureScannerPath' => '/staff/scanner',
    ])
@endsection
