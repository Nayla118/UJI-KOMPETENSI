@extends('layouts.admin')

@section('title', 'Booking Details - Travelo Admin')
@section('header', 'Booking Details')

@section('content')
<div class="space-y-6">
    <div class="flex justify-between items-center">
        <a href="{{ route('admin.bookings.index') }}" class="text-primary hover:text-blue-700">
            <i class="fas fa-arrow-left mr-2"></i>Back to Bookings
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Booking Info -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Booking Information</h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">Booking ID</span>
                    <span class="font-medium text-gray-800">#{{ $booking->id }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Booking Date</span>
                    <span class="font-medium text-gray-800">{{ $booking->booking_date->format('d M Y') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">People Count</span>
                    <span class="font-medium text-gray-800">{{ $booking->people_count }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Subtotal</span>
                    <span class="font-medium text-gray-800">Rp {{ number_format($booking->effectiveSubtotal(), 0, ',', '.') }}</span>
                </div>
                @if((float) $booking->discount_amount > 0 || $booking->promo_code)
                    <div class="flex justify-between">
                        <span class="text-gray-500">Promo code</span>
                        <span class="font-mono font-semibold text-green-700">{{ $booking->promo_code ?? '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Discount</span>
                        <span class="font-medium text-green-700">− Rp {{ number_format((float) $booking->discount_amount, 0, ',', '.') }}</span>
                    </div>
                    @if($booking->promoRedemption)
                        <div class="flex justify-between">
                            <span class="text-gray-500">Promo status</span>
                            <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $booking->promoRedemption->status === 'applied' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-600' }}">
                                {{ ucfirst($booking->promoRedemption->status) }}
                            </span>
                        </div>
                    @endif
                @endif
                <div class="flex justify-between border-t border-gray-100 pt-3">
                    <span class="text-gray-700 font-semibold">Total paid</span>
                    <span class="font-bold text-gray-900">Rp {{ number_format($booking->total_price, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Payment Status</span>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ payment_status_badge($booking->payment_status) }}">
                        {{ ucfirst($booking->payment_status) }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Booking Status</span>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ booking_status_badge($booking->booking_status) }}">
                        {{ ucfirst($booking->booking_status) }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Payment deadline</span>
                    <span class="font-medium text-gray-800">
                        {{ $booking->payment_expires_at?->format('d M Y H:i') ?? 'No deadline' }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Customer Info -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Customer Information</h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">Name</span>
                    <span class="font-medium text-gray-800">{{ $booking->user->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Email</span>
                    <span class="font-medium text-gray-800">{{ $booking->user->email }}</span>
                </div>
            </div>
        </div>

        <!-- Package Info -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Tour Package Information</h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">Package</span>
                    <span class="font-medium text-gray-800">{{ $booking->tourPackage->title }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Destination</span>
                    <span class="font-medium text-gray-800">{{ $booking->tourPackage->destination->name }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Duration</span>
                    <span class="font-medium text-gray-800">{{ $booking->tourPackage->duration_days }} days</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Price per Person</span>
                    <span class="font-medium text-gray-800">Rp {{ number_format($booking->tourPackage->price, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>

        <!-- Payment Info -->
        @if($booking->payment)
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Payment Information</h3>
            <div class="space-y-4">
                <div class="flex justify-between">
                    <span class="text-gray-500">Transaction ID</span>
                    <span class="font-medium text-gray-800">{{ $booking->payment->midtrans_transaction_id ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Payment Method</span>
                    <span class="font-medium text-gray-800">{{ $booking->payment->payment_method ?? 'N/A' }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Amount</span>
                    <span class="font-medium text-gray-800">Rp {{ number_format($booking->payment->amount, 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Status</span>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ payment_status_badge($booking->payment->payment_status) }}">
                        {{ ucfirst($booking->payment->payment_status) }}
                    </span>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Cancellation history -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-semibold text-gray-800">Cancellation Requests</h3>
            <a href="{{ route('admin.change-requests.index', ['search' => $booking->id]) }}" class="text-sm font-medium text-primary hover:underline">
                Open queue
            </a>
        </div>
        @forelse ($booking->changeRequests as $changeRequest)
            <div class="rounded-lg border border-gray-100 px-4 py-3 {{ $loop->first ? '' : 'mt-3' }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-700">
                        {{ $changeRequest->typeLabel() }}
                    </span>
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-slate-100 text-slate-700">{{ ucfirst($changeRequest->status) }}</span>
                    <span class="text-xs text-slate-400">#{{ $changeRequest->id }} · {{ $changeRequest->created_at?->format('d M Y H:i') }}</span>
                </div>
                <p class="mt-2 text-sm text-slate-700">
                    Visit date: <span class="font-medium">{{ $changeRequest->original_booking_date?->format('d M Y') }}</span>
                </p>
                @if ($changeRequest->reason)
                    <p class="mt-1 text-sm text-slate-600">{{ $changeRequest->reason }}</p>
                @endif
                @if ($changeRequest->admin_note)
                    <p class="mt-1 text-xs text-slate-500"><span class="font-semibold">Admin note:</span> {{ $changeRequest->admin_note }}</p>
                @endif
                @if ($changeRequest->status === 'approved')
                    <p class="mt-1 text-xs text-slate-500">
                        Refund: <span class="font-semibold">{{ ucfirst(str_replace('_', ' ', $changeRequest->refund_status)) }}</span>
                        @if ($changeRequest->refund_percentage !== null)
                            · {{ $changeRequest->refund_percentage }}%
                        @endif
                        @if ($changeRequest->refund_amount !== null)
                            · IDR {{ number_format((float) $changeRequest->refund_amount, 0, ',', '.') }}
                        @endif
                    </p>
                    @if ($changeRequest->refund_status === 'failed' && $changeRequest->refund_failure_reason)
                        <p class="mt-1 text-xs text-red-600">{{ $changeRequest->refund_failure_reason }}</p>
                    @endif
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">No cancellation requests for this booking.</p>
        @endforelse
    </div>

    @php
        $portalUser = auth()->user();
    @endphp

    <!-- Visitor identity documents -->
    @if ($portalUser?->hasPermission('visitor_documents.view'))
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-800">Visitor Identity Documents</h3>
                <p class="text-sm text-gray-500">Review the uploaded identity documents for every traveller on this booking. A document only becomes verified after a manual review.</p>
            </div>
            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-slate-100 text-slate-600">{{ $booking->visitors->count() }} visitor(s)</span>
        </div>

        @forelse ($booking->visitors as $visitor)
            @php
                $statusClasses = match ($visitor->document_status) {
                    \App\Models\BookingVisitor::DOC_VERIFIED => 'bg-green-100 text-green-700',
                    \App\Models\BookingVisitor::DOC_PENDING => 'bg-amber-100 text-amber-800',
                    \App\Models\BookingVisitor::DOC_REJECTED => 'bg-red-100 text-red-700',
                    \App\Models\BookingVisitor::DOC_PURGED => 'bg-slate-100 text-slate-600',
                    default => 'bg-slate-100 text-slate-600',
                };
            @endphp
            <div class="rounded-lg border border-gray-100 px-4 py-3 {{ $loop->first ? '' : 'mt-3' }}">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-gray-800">{{ $visitor->name }}</span>
                    @if ($visitor->is_booker)
                        <span class="px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-700">Booker</span>
                    @endif
                    <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $statusClasses }}">{{ $visitor->documentStatusLabel() }}</span>
                    <span class="text-xs text-slate-400">{{ $visitor->identity_type_label }}{{ $visitor->identity_number_masked ? ' · '.$visitor->identity_number_masked : '' }}</span>
                </div>

                @if ($visitor->document_rejection_reason)
                    <p class="mt-1 text-xs text-red-600"><span class="font-semibold">Rejection reason:</span> {{ $visitor->document_rejection_reason }}</p>
                @endif

                <div class="mt-2 flex flex-wrap items-center gap-3">
                    @if ($visitor->hasStoredDocument())
                        <a href="{{ route('admin.visitors.document', $visitor) }}" target="_blank" rel="noopener" class="text-sm font-medium text-primary hover:underline">
                            <i class="fas fa-file-alt mr-1"></i>View document
                        </a>

                        @if ($visitor->document_status !== \App\Models\BookingVisitor::DOC_VERIFIED)
                            <button type="button" data-doc-review="verified" data-url="{{ route('admin.visitors.document-review', $visitor) }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-green-600 text-white hover:bg-green-700">
                                Verify
                            </button>
                        @endif

                        @if ($visitor->document_status !== \App\Models\BookingVisitor::DOC_REJECTED)
                            <button type="button" data-doc-review="rejected" data-url="{{ route('admin.visitors.document-review', $visitor) }}" class="px-3 py-1.5 text-xs font-semibold rounded-lg border border-red-200 text-red-600 hover:bg-red-50">
                                Reject
                            </button>
                        @endif
                    @else
                        <span class="text-xs text-slate-500">No document uploaded yet.</span>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-slate-500">This booking has no visitor identity records (legacy booking).</p>
        @endforelse
    </div>
    @endif

    <!-- E-ticket reissue -->
    @if ($portalUser?->hasPermission('tickets.reissue'))
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-1">E-Ticket</h3>
        <p class="text-sm text-gray-500 mb-4">Reissuing bumps the ticket version and invalidates every token issued before it. Use it only for a genuine lost/invalid e-ticket.</p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
            <div class="flex justify-between md:flex-col md:justify-start gap-1">
                <span class="text-gray-500">Ticket version</span>
                <span class="font-semibold text-gray-800">{{ max(1, (int) $booking->ticket_version) }}</span>
            </div>
            <div class="flex justify-between md:flex-col md:justify-start gap-1">
                <span class="text-gray-500">Usage</span>
                <span class="font-semibold text-gray-800">{{ ucfirst($booking->ticket_usage_status) }}</span>
            </div>
            <div class="flex justify-between md:flex-col md:justify-start gap-1">
                <span class="text-gray-500">Eligible</span>
                <span class="font-semibold {{ $booking->isPaidAndConfirmed() && $booking->ticket_usage_status !== \App\Models\Booking::TICKET_USED ? 'text-green-700' : 'text-red-600' }}">
                    {{ $booking->isPaidAndConfirmed() && $booking->ticket_usage_status !== \App\Models\Booking::TICKET_USED ? 'Yes' : 'No' }}
                </span>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-3">
            <button type="button" id="reissue-ticket" data-url="{{ route('admin.tickets.reissue', $booking) }}" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed" {{ $booking->isPaidAndConfirmed() && $booking->ticket_usage_status !== \App\Models\Booking::TICKET_USED ? '' : 'disabled' }}>
                <i class="fas fa-rotate-right mr-1"></i>Reissue ticket
            </button>
            <span id="reissue-status" class="text-sm text-gray-500"></span>
        </div>

        <div id="reissue-result" class="hidden mt-4 rounded-lg border border-green-200 bg-green-50 p-4">
            <p class="text-sm font-semibold text-green-800">New ticket token — give this to the traveller</p>
            <textarea id="reissue-token" readonly rows="3" class="mt-2 w-full rounded-lg border border-green-200 bg-white p-3 font-mono text-xs"></textarea>
            <p class="mt-1 text-xs text-green-700">Previous tokens are invalid immediately.</p>
        </div>
    </div>
    @endif

    <!-- Status Update Forms -->
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Update Status</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <form action="{{ route('admin.bookings.updateStatus', $booking->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="flex gap-2">
                    <select name="booking_status" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="pending" {{ $booking->booking_status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="confirmed" {{ $booking->booking_status === 'confirmed' ? 'selected' : '' }}>Confirmed</option>
                        <option value="cancelled" {{ $booking->booking_status === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        <option value="completed" {{ $booking->booking_status === 'completed' ? 'selected' : '' }}>Completed</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-blue-700">Update</button>
                </div>
            </form>

            <form action="{{ route('admin.bookings.updatePaymentStatus', $booking->id) }}" method="POST">
                @csrf
                @method('PATCH')
                <div class="flex gap-2">
                    <select name="payment_status" class="flex-1 px-4 py-2 border border-gray-300 rounded-lg">
                        <option value="pending" {{ $booking->payment_status === 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="paid" {{ $booking->payment_status === 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="failed" {{ $booking->payment_status === 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="expired" {{ $booking->payment_status === 'expired' ? 'selected' : '' }}>Expired</option>
                    </select>
                    <button type="submit" class="px-4 py-2 bg-primary text-white rounded-lg hover:bg-blue-700">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    const jsonHeaders = {
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    };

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
            button.textContent = 'Saving...';

            try {
                const response = await fetch(url, { method: 'POST', headers: jsonHeaders, body });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || 'Unable to save the document review.');
                }

                window.location.reload();
            } catch (error) {
                window.alert(error.message);
                button.disabled = false;
                button.textContent = status === 'rejected' ? 'Reject' : 'Verify';
            }
        });
    });

    const reissueButton = document.getElementById('reissue-ticket');

    if (reissueButton) {
        reissueButton.addEventListener('click', async () => {
            if (!window.confirm('Reissue this ticket? Every token issued before now becomes invalid.')) {
                return;
            }

            const status = document.getElementById('reissue-status');
            const box = document.getElementById('reissue-result');
            const tokenField = document.getElementById('reissue-token');

            reissueButton.disabled = true;
            status.textContent = 'Reissuing...';

            try {
                const response = await fetch(reissueButton.dataset.url, {
                    method: 'POST',
                    headers: jsonHeaders,
                });
                const payload = await response.json().catch(() => ({}));

                if (!response.ok) {
                    throw new Error(payload.message || 'Unable to reissue this ticket.');
                }

                tokenField.value = payload.data?.ticket_token ?? '';
                box.classList.remove('hidden');
                status.textContent = payload.message || 'Ticket reissued.';
                status.className = 'text-sm text-green-700';
            } catch (error) {
                status.textContent = error.message;
                status.className = 'text-sm text-red-600';
                reissueButton.disabled = false;
            }
        });
    }
});
</script>
@endpush
