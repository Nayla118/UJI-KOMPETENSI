@extends('layouts.admin')

@section('title', 'Visitor Documents - Travelo Admin')

@section('content')
<div class="flex-1 overflow-y-auto">
    <header class="h-16 border-b border-slate-200 bg-white flex items-center justify-between px-8">
        <div class="flex items-center gap-2 text-slate-500">
            <span class="material-symbols-outlined text-slate-400">folder_shared</span>
            <h1 class="text-lg font-semibold text-slate-900">Visitor documents</h1>
        </div>
        <p class="text-sm text-slate-500">A ticket is only issued after every visitor document is verified.</p>
    </header>

    <div class="p-8">
        <div class="max-w-7xl mx-auto space-y-6">
            @if (session('success'))
                <div class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <a href="{{ route('admin.visitors.index', ['status' => 'pending']) }}"
                   class="rounded-2xl border p-5 hover:border-amber-300 {{ $stats['overdue'] > 0 ? 'border-red-200 bg-red-50' : 'border-amber-200 bg-amber-50' }}">
                    <p class="text-xs font-semibold uppercase tracking-wide {{ $stats['overdue'] > 0 ? 'text-red-700' : 'text-amber-700' }}">
                        Waiting for review
                    </p>
                    <p class="mt-2 text-3xl font-bold {{ $stats['overdue'] > 0 ? 'text-red-900' : 'text-amber-900' }}">{{ $stats['pending'] }}</p>
                    @if ($stats['overdue'] > 0)
                        <p class="mt-1 text-xs font-semibold text-red-700">{{ $stats['overdue'] }} waiting &gt; {{ $overdueDays }} days</p>
                    @endif
                </a>
                <a href="{{ route('admin.visitors.index', ['status' => 'verified']) }}"
                   class="rounded-2xl border border-green-200 bg-green-50 p-5 hover:border-green-300">
                    <p class="text-xs font-semibold uppercase tracking-wide text-green-700">Verified</p>
                    <p class="mt-2 text-3xl font-bold text-green-900">{{ $stats['verified'] }}</p>
                </a>
                <a href="{{ route('admin.visitors.index', ['status' => 'rejected']) }}"
                   class="rounded-2xl border border-slate-200 bg-slate-50 p-5 hover:border-slate-300">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-600">Rejected</p>
                    <p class="mt-2 text-3xl font-bold text-slate-800">{{ $stats['rejected'] }}</p>
                </a>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">How it works</p>
                    <p class="mt-2 text-sm text-slate-600">
                        Open the document, then verify or reject it. Rejections need a reason; the traveller can upload again.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <form method="GET" action="{{ route('admin.visitors.index') }}" class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                    <div class="sm:col-span-2">
                        <label for="search" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Search</label>
                        <input type="text" id="search" name="search" value="{{ $search }}"
                               placeholder="Visitor name, traveller email, or booking id"
                               class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                    </div>
                    <div>
                        <label for="status" class="block text-xs font-semibold uppercase tracking-wide text-slate-500">Status</label>
                        <select id="status" name="status" class="mt-1 w-full rounded-lg border-slate-300 text-sm focus:border-primary focus:ring-primary">
                            <option value="pending" @selected($status === 'pending')>Waiting for review</option>
                            <option value="verified" @selected($status === 'verified')>Verified</option>
                            <option value="rejected" @selected($status === 'rejected')>Rejected</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <button type="submit" class="w-full rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white hover:bg-primary/90">
                            Apply
                        </button>
                        @if ($search !== '')
                            <a href="{{ route('admin.visitors.index', ['status' => $status]) }}"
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
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Visitor</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Booking</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Destination</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Uploaded</th>
                                <th class="px-5 py-3 text-left font-semibold text-slate-500">Status</th>
                                <th class="px-5 py-3 text-right font-semibold text-slate-500">Review</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($visitors as $visitor)
                                @php
                                    $waitingDays = $visitor->document_uploaded_at
                                        ? (int) \Carbon\Carbon::parse($visitor->document_uploaded_at)->diffInDays(now())
                                        : null;
                                @endphp
                                <tr class="align-top">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-slate-800">{{ $visitor->name }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ strtoupper($visitor->identity_type) }}
                                            @if ($visitor->is_booker)
                                                · booker
                                            @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-4">
                                        <a href="{{ route('admin.bookings.show', $visitor->booking_id) }}" class="font-semibold text-primary hover:underline">
                                            Booking #{{ $visitor->booking_id }}
                                        </a>
                                        <p class="mt-1 text-xs text-slate-500">{{ $visitor->booking?->tourPackage?->title ?? 'Deleted package' }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            {{ $visitor->booking?->user?->name ?? 'Traveller' }}
                                            · {{ $visitor->booking?->user?->email }}
                                        </p>
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $visitor->booking?->tourPackage?->destination?->name ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 text-slate-600">
                                        {{ $visitor->document_uploaded_at?->format('d M Y H:i') ?? '—' }}
                                        @if ($visitor->document_status === 'pending' && $waitingDays !== null)
                                            <p class="mt-1 text-xs {{ $waitingDays >= $overdueDays ? 'font-semibold text-red-600' : 'text-slate-500' }}">
                                                Waiting {{ $waitingDays }} day{{ $waitingDays === 1 ? '' : 's' }}
                                                @if ($waitingDays >= $overdueDays)
                                                    · overdue
                                                @endif
                                            </p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold
                                            @class([
                                                'bg-amber-100 text-amber-800' => $visitor->document_status === 'pending',
                                                'bg-green-100 text-green-800' => $visitor->document_status === 'verified',
                                                'bg-red-100 text-red-700' => $visitor->document_status === 'rejected',
                                            ])">
                                            {{ ucfirst($visitor->document_status) }}
                                        </span>
                                        @if ($visitor->document_status === 'rejected' && $visitor->document_rejection_reason)
                                            <p class="mt-1 max-w-xs text-xs text-red-600">{{ $visitor->document_rejection_reason }}</p>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap justify-end gap-2">
                                            <a href="{{ route('admin.visitors.document', $visitor) }}" target="_blank" rel="noopener"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                                View
                                            </a>
                                            @if ($visitor->document_status !== 'verified')
                                                <button type="button" data-doc-review="verified" data-url="{{ route('admin.visitors.document-review', $visitor) }}"
                                                        class="rounded-lg bg-green-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-green-700">
                                                    Verify
                                                </button>
                                            @endif
                                            @if ($visitor->document_status !== 'rejected')
                                                <button type="button" data-doc-review="rejected" data-url="{{ route('admin.visitors.document-review', $visitor) }}"
                                                        class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">
                                                    Reject
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-12 text-center text-slate-500">
                                        Nothing waiting here. Switch the status filter to see reviewed documents.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{ $visitors->links() }}
        </div>
    </div>
</div>

<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    document.querySelectorAll('[data-doc-review]').forEach((button) => {
        button.addEventListener('click', async () => {
            const status = button.dataset.docReview;
            const url = button.dataset.url;
            let reason = null;

            if (status === 'rejected') {
                reason = window.prompt('Reason for rejecting this document (required):');
                if (!reason || !reason.trim()) {
                    return;
                }
            }

            const body = new FormData();
            body.append('_method', 'PATCH');
            body.append('status', status);
            if (reason) {
                body.append('reason', reason.trim());
            }

            button.disabled = true;
            const original = button.textContent;
            button.textContent = 'Saving...';

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body,
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || 'Unable to save the document review.');
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message);
                button.disabled = false;
                button.textContent = original;
            }
        });
    });
</script>
@endsection
