@extends('layouts.admin')
@section('title', 'Booking ' . $booking->booking_number)
@section('header', 'Booking ' . $booking->booking_number)
@section('breadcrumb', 'Operations / Bookings / ' . $booking->booking_number)
@section('content')
<div class="space-y-6">
    <!-- Action Header -->
    <div class="card p-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <x-status-badge :status="$booking->isOverdue() ? 'overdue' : $booking->status" />
            <span class="text-xs text-[#667085]">Source: <strong class="uppercase">{{ $booking->booking_source }}</strong> • Created {{ $booking->created_at->format('d M Y H:i') }}</span>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(auth()->user()->hasPermission('agreements.manage'))
                <form method="POST" action="{{ route('admin.agreements.generate', $booking) }}">@csrf<button class="btn-secondary text-xs">Generate Agreement</button></form>
            @endif
            @if(in_array($booking->status, ['confirmed', 'ready_for_pickup']) && !$booking->handover && auth()->user()->hasPermission('handovers.manage'))
                <a href="{{ route('admin.handovers.create', $booking) }}" class="btn-primary text-xs">Process Handover</a>
            @endif
            @if($booking->handover)
                <a href="{{ route('admin.handovers.pdf', $booking->handover) }}" class="btn-secondary text-xs">Handover PDF</a>
            @endif
            @if($booking->status === 'active' && !$booking->vehicleReturn && auth()->user()->hasPermission('returns.manage'))
                <a href="{{ route('admin.returns.create', $booking) }}" class="btn-accent text-xs">Process Return</a>
            @endif
            @if($booking->vehicleReturn)
                <a href="{{ route('admin.returns.pdf', $booking->vehicleReturn) }}" class="btn-secondary text-xs">Return PDF</a>
            @endif
            @if($booking->status === 'pending' && auth()->user()->hasPermission('bookings.manage'))
                <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf<input type="hidden" name="status" value="confirmed"><button class="btn-accent text-xs">Confirm Booking</button></form>
            @endif
            @if($booking->status === 'confirmed' && auth()->user()->hasPermission('bookings.manage'))
                <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf<input type="hidden" name="status" value="ready_for_pickup"><button class="btn-secondary text-xs">Mark Ready</button></form>
            @endif
        </div>
    </div>

    @if($booking->extension_requested_at && $booking->requested_return_at)
        <div class="rounded-xl border border-[#D1D5DB] bg-[#F4F5F7] p-4 flex flex-wrap items-center justify-between gap-3 text-sm text-[#181D23]">
            <span><strong>Customer Extension Request:</strong> Requested new return date <strong>{{ $booking->requested_return_at->format('d M Y H:i') }}</strong> ({{ $booking->extension_requested_at->diffForHumans() }}).</span>
            @if(auth()->user()->hasPermission('bookings.manage'))
                <form method="POST" action="{{ route('admin.bookings.customer-request', $booking) }}" class="flex gap-2">
                    @csrf<input type="hidden" name="type" value="extension">
                    <button name="action" value="approve" class="btn-accent text-xs px-3 py-1.5">Approve &amp; Reprice</button>
                    <button name="action" value="dismiss" class="btn-secondary text-xs px-3 py-1.5">Dismiss</button>
                </form>
            @endif
        </div>
    @endif

    @if($booking->cancellation_requested_at)
        <div class="rounded-xl border border-[#DC2626]/30 bg-[#FEF2F2] p-4 flex flex-wrap items-center justify-between gap-3 text-sm text-rose-900">
            <span><strong>Customer Cancellation Request:</strong> {{ $booking->cancellation_reason ?: 'No reason specified' }} ({{ $booking->cancellation_requested_at->diffForHumans() }}).</span>
            @if(auth()->user()->hasPermission('bookings.cancel'))
                <form method="POST" action="{{ route('admin.bookings.customer-request', $booking) }}" class="flex gap-2">
                    @csrf<input type="hidden" name="type" value="cancellation">
                    <button name="action" value="approve" class="btn-danger text-xs px-3 py-1.5">Approve Cancellation</button>
                    <button name="action" value="dismiss" class="btn-secondary text-xs px-3 py-1.5">Dismiss</button>
                </form>
            @endif
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8 space-y-6">
            <!-- Core Info -->
            <div class="grid gap-4 md:grid-cols-2">
                <div class="card p-5 text-sm space-y-1.5">
                    <h3 class="font-bold text-[#181D23] mb-2">Customer</h3>
                    <p><a href="{{ route('admin.customers.show', $booking->customer) }}" class="font-bold text-[#181D23] hover:underline">{{ $booking->customer->full_name }}</a></p>
                    <p class="text-xs text-[#475467]">{{ $booking->customer->phone }} • {{ $booking->customer->email }}</p>
                    <p class="text-xs">{{ strtoupper($booking->customer->id_type) }}: <strong>{{ $booking->customer->id_number }}</strong></p>
                    <p class="text-xs">DL: {{ $booking->customer->driving_licence_no ?: '—' }} • Verified: <strong>{{ $booking->customer->is_verified ? 'Yes' : 'No' }}</strong></p>
                </div>
                <div class="card p-5 text-sm space-y-1.5">
                    <h3 class="font-bold text-[#181D23] mb-2">Vehicle &amp; Schedule</h3>
                    <p><a href="{{ route('admin.vehicles.show', $booking->vehicle) }}" class="font-bold text-[#181D23] hover:underline">{{ $booking->vehicle->name }} ({{ $booking->vehicle->registration_number }})</a></p>
                    <p class="text-xs"><strong>Pickup:</strong> {{ $booking->pickup_at->format('d M Y H:i') }} ({{ $booking->pickupBranch->name }})</p>
                    <p class="text-xs"><strong>Return:</strong> {{ $booking->return_at->format('d M Y H:i') }} ({{ $booking->returnBranch->name }})</p>
                    <p class="text-xs"><strong>Type:</strong> {{ ucfirst(str_replace('_', ' ', $booking->rental_type)) }} • Driver: <strong>{{ $booking->driver?->full_name ?? 'None' }}</strong></p>
                </div>
            </div>

            <!-- Pricing Breakdown -->
            <div class="card p-5 text-sm">
                <h3 class="font-bold text-[#181D23] mb-3">Itemized Pricing Snapshot ({{ $booking->duration_days }} day(s))</h3>
                <div class="grid sm:grid-cols-2 gap-x-8 gap-y-1.5 text-xs">
                    <div class="flex justify-between"><span>Base Rental</span><span>{{ money($booking->rental_amount) }}</span></div>
                    <div class="flex justify-between"><span>Seasonal Adjustment</span><span>{{ money($booking->seasonal_adjustment) }}</span></div>
                    <div class="flex justify-between"><span>Weekend Surcharge</span><span>{{ money($booking->weekend_surcharge) }}</span></div>
                    <div class="flex justify-between"><span>Driver Charge</span><span>{{ money($booking->driver_charge) }}</span></div>
                    <div class="flex justify-between"><span>Add-ons</span><span>{{ money($booking->addons_total) }}</span></div>
                    <div class="flex justify-between"><span>Delivery / Collection</span><span>{{ money($booking->delivery_charge + $booking->collection_charge) }}</span></div>
                    <div class="flex justify-between text-[#059669]"><span>Discounts</span><span>- {{ money($booking->long_term_discount + $booking->discount_amount) }}</span></div>
                    <div class="flex justify-between"><span>Tax ({{ $booking->tax_rate }}%)</span><span>{{ money($booking->tax_amount) }}</span></div>
                    <div class="flex justify-between"><span>Extra Return Charges</span><span>{{ money($booking->extra_charges_total) }}</span></div>
                    <div class="flex justify-between font-bold text-[#181D23]"><span>Grand Total</span><span>{{ money($booking->grand_total) }}</span></div>
                    <div class="flex justify-between text-[#059669] font-bold"><span>Paid (Rental)</span><span>{{ money($booking->paid_amount) }}</span></div>
                    <div class="flex justify-between text-[#DC2626] font-bold"><span>Balance Due</span><span>{{ money($booking->balance_amount) }}</span></div>
                </div>
                <div class="mt-3 rounded-lg bg-slate-50 border border-[#E5E7EB] px-3 py-2 text-xs flex justify-between">
                    <span>Refundable Security Deposit (Held Separately): <strong>{{ money($booking->security_deposit) }}</strong></span>
                    <span>Collected: <strong>{{ money($booking->securityDeposit?->collected_amount ?? 0) }}</strong> • Status: <strong class="uppercase">{{ $booking->securityDeposit?->status ?? 'pending' }}</strong></span>
                </div>
            </div>

            <!-- Payments -->
            @if(($booking->handover?->photos && count($booking->handover->photos)) || ($booking->vehicleReturn?->photos && count($booking->vehicleReturn->photos)))
                <div class="card p-5 space-y-3">
                    <h3 class="font-bold text-sm text-[#181D23]">Inspection Photos</h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        @foreach(($booking->handover?->photos ?? []) as $ph)
                            <a href="{{ asset('storage/' . $ph) }}" target="_blank" class="block rounded-lg overflow-hidden border border-[#E5E7EB]"><img src="{{ asset('storage/' . $ph) }}" class="h-24 w-full object-cover" alt="Handover"><span class="block bg-slate-50 px-2 py-0.5 text-[10px] text-[#475467]">Handover</span></a>
                        @endforeach
                        @foreach(($booking->vehicleReturn?->photos ?? []) as $ph)
                            <a href="{{ asset('storage/' . $ph) }}" target="_blank" class="block rounded-lg overflow-hidden border border-[#E5E7EB]"><img src="{{ asset('storage/' . $ph) }}" class="h-24 w-full object-cover" alt="Return"><span class="block bg-[#F4F5F7] px-2 py-0.5 text-[10px] text-[#343D48]">Return</span></a>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="card overflow-x-auto">
                <div class="px-5 py-3 border-b border-[#E5E7EB] flex justify-between items-center"><h3 class="font-bold text-sm text-[#181D23]">Payments &amp; Receipts</h3></div>
                <table class="w-full divide-y divide-[#E5E7EB] text-xs">
                    <thead class="bg-slate-50"><tr><th class="th">Receipt #</th><th class="th">Type</th><th class="th">Method</th><th class="th">Date</th><th class="th">Amount</th><th class="th">Status</th><th class="th"></th></tr></thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @forelse($booking->payments as $p)
                            <tr>
                                <td class="td font-bold">{{ $p->receipt_number }}</td>
                                <td class="td capitalize">{{ str_replace('_', ' ', $p->payment_type) }}</td>
                                <td class="td uppercase">{{ $p->method_code }}</td>
                                <td class="td">{{ $p->paid_at->format('d M Y H:i') }}</td>
                                <td class="td font-semibold">{{ money($p->amount) }}</td>
                                <td class="td"><x-status-badge :status="$p->status" /></td>
                                <td class="td text-right"><a href="{{ route('admin.payments.receipt', $p) }}" class="text-[#181D23] font-semibold hover:underline">PDF</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="td text-center text-[#9CA3AF]">No payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Status History -->
            <div class="card p-5">
                <h3 class="font-bold text-sm text-[#181D23] mb-3">Workflow Timeline</h3>
                <div class="space-y-2 text-xs">
                    @foreach($booking->statusHistories as $h)
                        <div class="flex justify-between border-b border-[#E5E7EB] pb-2">
                            <span><strong class="uppercase">{{ $h->to_status }}</strong> — {{ $h->note }} <span class="text-[#9CA3AF]">by {{ $h->changer?->name ?? 'System' }}</span></span>
                            <span class="text-[#9CA3AF]">{{ $h->created_at->format('d M Y H:i') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Right Sidebar Actions -->
        <div class="lg:col-span-4 space-y-5">
            @if(auth()->user()->hasPermission('payments.record') && !in_array($booking->status, ['cancelled', 'no_show']))
                <form method="POST" action="{{ route('admin.payments.store') }}" class="card p-5 space-y-3">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $booking->id }}">
                    <h3 class="text-sm font-bold text-[#181D23]">Record Payment</h3>
                    <select name="payment_type" class="form-input">
                        <option value="advance">Advance Payment</option>
                        <option value="rental">Rental Payment</option>
                        <option value="balance">Balance Settlement</option>
                        <option value="deposit">Security Deposit (Separate)</option>
                        <option value="extra_charge">Extra Charges</option>
                    </select>
                    <select name="method_code" class="form-input"><option value="cash">Cash</option><option value="bank_transfer">Bank Transfer</option><option value="card">Card (POS Ref Only)</option><option value="online_transfer">Online / QR</option></select>
                    <input name="amount" type="number" step="0.01" required placeholder="Amount (LKR)" value="{{ $booking->balance_amount > 0 ? $booking->balance_amount : '' }}" class="form-input">
                    <input name="reference_number" placeholder="Receipt / Transfer Ref (no card #)" class="form-input">
                    <button class="btn-accent w-full text-xs">Record Payment</button>
                </form>
            @endif

            @if(auth()->user()->hasPermission('bookings.manage') && !in_array($booking->status, ['completed', 'cancelled', 'no_show']))
                <form method="POST" action="{{ route('admin.bookings.reschedule', $booking) }}" class="card p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#181D23]">Extend / Reschedule</h3>
                    <input type="datetime-local" name="pickup_at" value="{{ $booking->pickup_at->format('Y-m-d\TH:i') }}" required class="form-input">
                    <input type="datetime-local" name="return_at" value="{{ $booking->return_at->format('Y-m-d\TH:i') }}" required class="form-input">
                    <input name="note" placeholder="Reason / note" class="form-input">
                    <button class="btn-primary w-full text-xs">Update Dates &amp; Reprice</button>
                </form>

                <form method="POST" action="{{ route('admin.bookings.assign-driver', $booking) }}" class="card p-5 space-y-3">
                    @csrf
                    <h3 class="text-sm font-bold text-[#181D23]">Assign Chauffeur</h3>
                    <select name="driver_id" required class="form-input">
                        @forelse($availableDrivers as $d)
                            <option value="{{ $d->id }}" @selected($booking->driver_id == $d->id)>{{ $d->full_name }} ({{ money($d->daily_rate) }}/day)</option>
                        @empty
                            <option value="">No available drivers</option>
                        @endforelse
                    </select>
                    <button class="btn-secondary w-full text-xs" @disabled($availableDrivers->isEmpty())>Assign Driver</button>
                </form>
            @endif

            @if($booking->invoices->count())
                <div class="card p-5 space-y-2 text-xs">
                    <h3 class="text-sm font-bold text-[#181D23]">Invoices &amp; Agreements</h3>
                    @foreach($booking->invoices as $inv)
                        <div class="flex justify-between items-center"><a href="{{ route('admin.invoices.show', $inv) }}" class="font-semibold text-[#181D23] hover:underline">{{ $inv->invoice_number }}</a><a href="{{ route('admin.invoices.pdf', $inv) }}" class="text-[#343D48] font-semibold">PDF</a></div>
                    @endforeach
                    @foreach($booking->agreements as $agr)
                        <div class="flex justify-between items-center"><a href="{{ route('admin.agreements.show', $agr) }}" class="font-semibold text-[#181D23] hover:underline">{{ $agr->agreement_number }}</a><a href="{{ route('admin.agreements.pdf', $agr) }}" class="text-[#343D48] font-semibold">PDF</a></div>
                    @endforeach
                </div>
            @endif

            @if(auth()->user()->hasPermission('bookings.cancel') && in_array($booking->status, ['pending', 'confirmed', 'ready_for_pickup']))
                <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" class="card p-5 space-y-2" onsubmit="return confirm('Cancel this booking?')">
                    @csrf
                    <input type="hidden" name="status" value="cancelled">
                    <h3 class="text-sm font-bold text-[#DC2626]">Cancel Booking</h3>
                    <input name="note" required placeholder="Cancellation reason" class="form-input">
                    <button class="btn-danger w-full text-xs">Cancel Booking</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection
