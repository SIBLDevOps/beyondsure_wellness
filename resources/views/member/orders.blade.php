@extends('layouts.member')

@section('title', 'My Orders')

@section('content')
    @php
        $confirmedOrders = $orders->whereIn('status', ['paid', 'settled']);
        $pendingOrders = $orders->where('status', 'pending_payment');
        // An unpaid order is in one of three places: nothing sent yet, sent and being checked, or sent and not accepted.
        $underReviewOrders = $pendingOrders->filter(fn ($o) => $o->payment?->status === 'pending');
        $rejectedOrders = $pendingOrders->filter(fn ($o) => $o->payment?->status === 'rejected');
        $toPayOrders = $pendingOrders->reject(fn ($o) => $o->payment?->status === 'pending');
        $totalOrderSpent = $confirmedOrders->sum('amount');
        $totalOrderBv = $confirmedOrders->sum('bv');
    @endphp

    @foreach ($rejectedOrders as $order)
        <div class="alert alert-danger d-flex flex-wrap gap-2 align-items-center justify-content-between" role="alert">
            <div><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Your payment for order {{ $order->order_code }} could not be verified.</strong> Check the reference number against your bank receipt and send it again.</div>
            <a href="{{ route('member.orders.pay', $order) }}" class="btn btn-sm btn-danger">Send payment again</a>
        </div>
    @endforeach
    @foreach ($underReviewOrders as $order)
        <div class="alert alert-info d-flex gap-2 align-items-start" role="status">
            <i class="bi bi-hourglass-split mt-1"></i>
            <div><strong>We have your payment for order {{ $order->order_code }}.</strong> Our team is checking it. You do not need to pay again; your order is confirmed as soon as it is approved.</div>
        </div>
    @endforeach

    {{-- 4-Card Order Summary Strip --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border h-100">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <div class="stat-icon bg-primary-subtle text-primary"><i class="bi bi-bag-check"></i></div>
                    <div>
                        <div class="text-secondary small">Total Orders</div>
                        <div class="fs-5 fw-bold">{{ $orders->count() }}</div>
                        <div class="text-body-tertiary" style="font-size: .72rem;">{{ $confirmedOrders->count() }} confirmed</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border h-100">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <div class="stat-icon bg-warning-subtle text-warning-emphasis"><i class="bi bi-hourglass-split"></i></div>
                    <div>
                        <div class="text-secondary small">Awaiting Payment</div>
                        <div class="fs-5 fw-bold {{ $toPayOrders->count() > 0 ? 'text-warning-emphasis' : '' }}">{{ $toPayOrders->count() }}</div>
                        <div class="text-body-tertiary" style="font-size: .72rem;">{{ $underReviewOrders->count() > 0 ? $underReviewOrders->count().' under review' : 'Pending checkout' }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border h-100">
                <div class="card-body py-3 d-flex align-items-center gap-3">
                    <div class="stat-icon bg-success-subtle text-success"><i class="bi bi-currency-rupee"></i></div>
                    <div>
                        <div class="text-secondary small">Total Purchased</div>
                        <div class="fs-5 fw-bold">₹{{ number_format($totalOrderSpent, 0) }}</div>
                        <div class="text-body-tertiary" style="font-size: .72rem;">Paid &amp; settled</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card border">
        <div class="card-header bg-light-subtle border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h2 class="h6 mb-0 fw-semibold"><i class="bi bi-bag-check me-2 text-success"></i>Order History</h2>
                <div class="text-body-tertiary small">All plan bundle orders placed under your member account</div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: 190px;">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-secondary"></i></span>
                    <input type="text" class="form-control" placeholder="Search orders…" data-table-filter="#memberOrdersTable">
                </div>
                <a href="{{ route('member.plans.index') }}" class="btn btn-sm btn-success"><i class="bi bi-cart-plus me-1"></i>New Order</a>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="memberOrdersTable" data-sortable>
                <thead class="table-light text-secondary small">
                    <tr>
                        <th class="ps-3" data-sort-key="text">Order Code</th>
                        <th data-sort-key="text">Plan Bundle</th>
                        <th data-sort-key="number" class="text-end">Amount</th>
                        <th>Payment</th>
                        <th class="text-center">Order Status</th>
                        <th>Placed On</th>
                        <th class="text-end pe-3">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($orders as $order)
                        @php
                            $statusColor = match ($order->status) {
                                'settled' => 'success',
                                'paid' => 'info',
                                'cancelled' => 'danger',
                                default => 'warning',
                            };
                            $statusLabel = str_replace('_', ' ', $order->status);
                            $paymentState = $order->status === 'pending_payment' ? $order->payment?->status : null;
                            if ($paymentState === 'pending') {
                                [$statusColor, $statusLabel] = ['info', 'payment under review'];
                            } elseif ($paymentState === 'rejected') {
                                [$statusColor, $statusLabel] = ['danger', 'payment not verified'];
                            }
                            $paymentBadge = match ($order->payment?->status) {
                                'pending' => 'Under review',
                                'rejected' => 'Not verified',
                                default => $order->payment?->status,
                            };
                        @endphp
                        <tr>
                            <td class="ps-3 font-monospace small fw-semibold">{{ $order->order_code }}</td>
                            <td class="fw-medium">{{ $order->plan->name }}</td>
                            <td class="text-end fw-semibold" data-sort-value="{{ $order->amount }}">₹{{ number_format($order->amount, 0) }}</td>
                            <td class="small">
                                @if ($order->payment)
                                    <span>{{ $order->payment->methodLabel() }}</span>
                                    <span class="badge bg-light {{ $order->payment->status === 'rejected' ? 'text-danger' : 'text-secondary' }} border ms-1 text-capitalize">{{ $paymentBadge }}</span>
                                @else
                                    <span class="text-body-tertiary">Not submitted</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-{{ $statusColor }}-subtle text-{{ $statusColor === 'warning' || $statusColor === 'info' ? $statusColor.'-emphasis' : $statusColor }}">
                                    {{ $statusLabel }}
                                </span>
                            </td>
                            <td class="text-body-tertiary small">{{ $order->created_at->format('d M Y') }}</td>
                            <td class="text-end pe-3">
                                @if ($paymentState === 'pending')
                                    <a href="{{ route('member.orders.pay', $order) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-eye me-1"></i>View payment</a>
                                @elseif ($paymentState === 'rejected')
                                    <a href="{{ route('member.orders.pay', $order) }}" class="btn btn-sm btn-danger"><i class="bi bi-arrow-repeat me-1"></i>Pay again</a>
                                @elseif ($order->status === 'pending_payment')
                                    <a href="{{ route('member.orders.pay', $order) }}" class="btn btn-sm btn-success"><i class="bi bi-credit-card me-1"></i>Pay now</a>
                                @elseif (in_array($order->status, ['paid', 'settled'], true))
                                    <a href="{{ route('member.orders.invoice', $order) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success"><i class="bi bi-receipt me-1"></i>Invoice</a>
                                @elseif ($order->status === 'cancelled')
                                    <span class="text-body-tertiary small">&mdash;</span>
                                @else
                                    <span class="text-body-tertiary small"><i class="bi bi-check2-circle text-success me-1"></i>Confirmed</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-body-tertiary py-4">No orders yet — <a href="{{ route('member.plans.index') }}" class="link-success">browse plans</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
