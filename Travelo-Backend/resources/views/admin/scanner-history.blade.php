@extends('layouts.admin')

@section('title', 'Scan History - Travelo Admin')

@section('content')
<div class="flex-1 overflow-y-auto">
    <header class="h-16 border-b border-slate-200 bg-white flex items-center justify-between px-8">
        <div class="flex items-center gap-2 text-slate-500">
            <span class="material-symbols-outlined text-slate-400">fact_check</span>
            <h1 class="text-lg font-semibold text-slate-900">Scan history</h1>
        </div>
        <p class="text-sm text-slate-500">Every redeemed ticket, with the gate operator who scanned it.</p>
    </header>

    <div class="p-8">
        <div class="max-w-7xl mx-auto space-y-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Scanned today</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['today'] }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Last 7 days</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['week'] }}</p>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">All time</p>
                    <p class="mt-2 text-3xl font-bold text-slate-900">{{ $stats['total'] }}</p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <form method="GET" action="{{ route('admin.scanner.history') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-5">
                    <div class="sm:col-span-2">
                        <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Search</label>
                        <input type="text" id="search" name="search" value="{{ $search }}"
                               placeholder="Traveller, staff, destination, or booking id"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label for="from" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">From</label>
                        <input type="date" id="from" name="from" value="{{ $from?->toDateString() }}"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label for="to" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">To</label>
                        <input type="date" id="to" name="to" value="{{ $to?->toDateString() }}"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="w-full rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary/90">
                            Apply
                        </button>
                        @if ($search !== '' || $from !== null || $to !== null)
                            <a href="{{ route('admin.scanner.history') }}"
                               class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-50">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Scanned at</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Booking</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Traveller</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Package / destination</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Visitors</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Scanned by</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($bookings as $booking)
                                <tr>
                                    <td class="px-5 py-4 text-slate-700">
                                        {{ $booking->ticket_used_at?->format('d M Y H:i') ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <a href="{{ route('admin.bookings.show', $booking->id) }}" class="font-semibold text-primary hover:underline">
                                            Booking #{{ $booking->id }}
                                        </a>
                                    </td>
                                    <td class="px-5 py-4">
                                        <p class="text-slate-800">{{ $booking->user?->name ?? 'Deleted user' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">{{ $booking->user?->email }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $booking->tourPackage?->title ?? '-' }}
                                        <p class="mt-1 text-xs text-slate-500">{{ $booking->tourPackage?->destination?->name ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">{{ $booking->people_count }}</td>
                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $booking->scannedBy?->name ?? 'Unknown / reissued' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                        No ticket has been scanned with these filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $bookings->links() }}
        </div>
    </div>
</div>
@endsection
