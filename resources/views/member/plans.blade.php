@extends('layouts.member')

@section('title', 'Plans')

@section('content')
    @error('plan') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror

    @if (! auth('member')->user()->hasBought())
        @php
            $waiting = auth('member')->user()->orders()->with('payment')->where('status', 'pending_payment')->latest()->first();
            $waitingPayment = $waiting?->payment?->status;
        @endphp
        @if ($waiting && $waitingPayment === 'pending')
            {{-- The money has been sent: say so, and do not ask for it again. --}}
            <div class="alert alert-info d-flex flex-wrap gap-2 align-items-center justify-content-between" role="status">
                <div><i class="bi bi-hourglass-split me-1"></i><strong>We have your payment</strong> for order {{ $waiting->order_code }}. Our team is checking it; your wallet, team and earnings open as soon as it is approved.</div>
                <a href="{{ route('member.orders.index') }}" class="btn btn-sm btn-outline-secondary">View order</a>
            </div>
        @elseif ($waiting && $waitingPayment === 'rejected')
            <div class="alert alert-danger d-flex flex-wrap gap-2 align-items-center justify-content-between" role="alert">
                <div><i class="bi bi-exclamation-triangle-fill me-1"></i><strong>Your payment for order {{ $waiting->order_code }} could not be verified.</strong> Check the reference number against your bank receipt and send it again.</div>
                <a href="{{ route('member.orders.pay', $waiting) }}" class="btn btn-sm btn-danger">Send payment again</a>
            </div>
        @elseif ($waiting)
            <div class="alert alert-warning d-flex flex-wrap gap-2 align-items-center justify-content-between" role="status">
                <div><i class="bi bi-hourglass-split me-1"></i><strong>Complete your payment</strong> for order {{ $waiting->order_code }} to activate your account.</div>
                <a href="{{ route('member.orders.pay', $waiting) }}" class="btn btn-sm btn-warning">Pay now</a>
            </div>
        @else
            <div class="alert alert-success d-flex gap-2 align-items-start" role="status">
                <i class="bi bi-stars fs-5"></i>
                <div><strong>Choose a plan to get started.</strong> Your wallet, team and earnings open as soon as your first payment is approved.</div>
            </div>
        @endif
    @endif
    <p class="text-secondary mb-3">
        Pick a wellness plan bundle — you'll confirm billing and complete payment on the next step.
        @if ($region ?? null)<span class="badge bg-info-subtle text-info-emphasis border border-info-subtle ms-1"><i class="bi bi-geo-alt me-1"></i>Plans for {{ $region->name }}</span>@endif
    </p>

    {{-- Plans Comparison Table. Wide by nature, so on a phone only the cards below are shown: they carry the same plans. --}}
    <div class="card border mb-4 d-none d-md-block">
        <div class="card-header bg-light-subtle border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div>
                <h2 class="h6 mb-0 fw-semibold"><i class="bi bi-table me-2 text-success"></i>Plan Bundles Comparison</h2>
                <div class="text-body-tertiary small">Compare prices and included wellness products side by side</div>
            </div>
            <span class="badge bg-light text-secondary border">{{ $plans->count() }} plans available</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light text-secondary small">
                    <tr>
                        <th>Plan</th>
                        <th>Included Products</th>
                        <th class="text-end">Price</th>
                        <th class="text-end">Total Payable</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($plans as $i => $plan)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $plan->name }}</div>
                                <div class="text-body-tertiary small">{{ \App\Support\RichText::snippet($plan->description, 160) }}</div>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach ($plan->products as $product)
                                        <span class="badge bg-light text-secondary border fw-normal">{{ $product->pivot->qty }}× {{ $product->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="text-end fw-bold">
                                ₹{{ number_format($plan->price, 0) }}
                                <div class="text-body-tertiary fw-normal" style="font-size: .7rem;">excl. GST</div>
                            </td>
                            <td class="text-end fw-semibold">
                                ₹{{ number_format($plan->totalPayable(), 0) }}
                                <div class="text-body-tertiary fw-normal" style="font-size: .7rem;">+ ₹{{ number_format($plan->gstAmount(), 0) }} GST</div>
                            </td>
                            <td class="text-end">
                                <form method="POST" action="{{ route('member.plans.buy', $plan) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $i === 2 ? 'btn-success' : 'btn-outline-success' }}">
                                        <i class="bi bi-cart-plus me-1"></i>Buy now
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="row g-4">
        @foreach ($plans as $i => $plan)
            <div class="col-md-6">
                <div class="card border h-100 hover-lift {{ $i === 2 ? 'plan-card-popular' : '' }}">
                    @if ($i === 2)
                        <div class="text-center">
                            <span class="badge bg-success rounded-pill position-relative" style="top: -12px;">Most popular</span>
                        </div>
                    @endif
                    <div class="card-body d-flex flex-column {{ $i === 2 ? 'pt-0' : '' }}">
                        <div class="fw-semibold fs-5">{{ $plan->name }}</div>
                        <div class="text-secondary small mt-1 rich-text">{!! \App\Support\RichText::render($plan->description) !!}</div>

                        <ul class="list-unstyled small text-secondary mb-3">
                            @foreach ($plan->products as $product)
                                <li class="mb-1"><i class="bi bi-check-lg text-success me-1"></i>{{ $product->pivot->qty }}× {{ $product->name }}</li>
                            @endforeach
                        </ul>

                        <div class="d-flex align-items-center justify-content-between mt-auto pt-3 border-top">
                            <div>
                                <div class="fs-3 fw-bold">₹{{ number_format($plan->totalPayable(), 0) }}</div>
                                <div class="text-body-tertiary small">₹{{ number_format($plan->price, 0) }} + ₹{{ number_format($plan->gstAmount(), 0) }} GST</div>
                            </div>
                            <form method="POST" action="{{ route('member.plans.buy', $plan) }}">
                                @csrf
                                <button class="btn {{ $i === 2 ? 'btn-success' : 'btn-outline-success' }}">Buy now</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Invite links for someone who has not activated yet: below the plans, so buying comes first on a small screen. --}}
    @if (! auth('member')->user()->hasBought())
        <div class="mt-4">
            @include('member.partials.share-links', ['member' => auth('member')->user()])
        </div>
    @endif
@endsection
