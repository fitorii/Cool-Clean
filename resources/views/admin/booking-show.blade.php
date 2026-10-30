@extends('layouts.admin')

@section('title', 'Booking ' . $booking->BOOKING_NO . ' - CoolClean')

@section('content')
<style>
    .bs-title    { font-size: 1.875rem; font-weight: 700; color: #1e293b; margin: 0; }
    .bs-subtitle { color: #64748b; margin: 4px 0 24px; }

    .bs-cards { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; margin-bottom: 48px; }
    .bs-card  { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
                padding: 20px 24px; color: #334155; box-shadow: 0 1px 2px rgba(0,0,0,.05); }
    .bs-card b { color: #1e293b; font-weight: 600; }

    .bs-details { background: #fff; border-radius: 20px; padding: 40px 28px;
                  box-shadow: 0 10px 30px rgba(15,23,42,.08); margin-bottom: 56px; color: #334155; }
    .bs-details p { margin: 0 0 18px; }
    .bs-details p:last-child { margin-bottom: 0; }
    .bs-details b { color: #1e293b; font-weight: 600; }

    .bs-h2 { font-size: 1.25rem; font-weight: 700; color: #1e293b; margin: 0 0 40px; }

    .bs-table-wrap { background: #fff; border-radius: 20px; overflow-x: auto;
                     box-shadow: 0 10px 30px rgba(15,23,42,.08); }
    .bs-table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
    .bs-table th { color: #64748b; font-size: .75rem; font-weight: 600; text-transform: uppercase;
                   letter-spacing: .05em; padding: 20px; border-bottom: 1px solid #e2e8f0; }
    .bs-table td { color: #1e293b; padding: 18px 20px; border-bottom: 1px solid #f1f5f9; }
    .bs-table tr:last-child td { border-bottom: none; }

    @media (max-width: 1024px) { .bs-cards { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 640px)  { .bs-cards { grid-template-columns: 1fr; } }
</style>

<h1 class="bs-title">Booking {{ $booking->BOOKING_NO }}</h1>
<p class="bs-subtitle">View the full details and progress of this booking.</p>

<div class="bs-cards">
    <div class="bs-card">Status <b>{{ $booking->BOOKING_STATUS }}</b></div>
    <div class="bs-card">Customer <b>{{ $booking->customer->user->FULL_NAME ?? '-' }}</b></div>
    <div class="bs-card">Driver <b>{{ $booking->driver->user->FULL_NAME ?? 'Not assigned' }}</b></div>
    <div class="bs-card">Total <b>RM {{ number_format($booking->TOTAL_AMOUNT, 2) }}</b></div>
</div>

<div class="bs-details">
    <p><b>Pickup:</b> {{ $booking->PICKUP_ADDRESS }}</p>
    <p><b>Services:</b> {{ $booking->SERVICE_SUMMARY ?: '-' }}</p>
    <p><b>Payment:</b> {{ $booking->payment->PAYMENT_STATUS ?? $booking->payment->STATUS ?? 'Not paid' }}</p>
    <p><b>Laundry:</b> {{ $booking->laundryLocation->LOCATION_NAME ?? $booking->laundryLocation->NAME ?? 'Not assigned' }}</p>
</div>

<h2 class="bs-h2">Status history</h2>

<div class="bs-table-wrap">
    <table class="bs-table">
        <thead>
            <tr>
                <th>Time</th>
                <th>Status</th>
                <th>Remarks</th>
                <th>Updated by</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($booking->statusHistory->sortByDesc('UPDATED_AT') as $history)
                <tr>
                    <td>{{ $history->UPDATED_AT ? \Carbon\Carbon::parse($history->UPDATED_AT)->format('d M Y H:i') : '-' }}</td>
                    <td>{{ $history->STATUS }}</td>
                    <td>{{ $history->REMARKS ?: '-' }}</td>
                    <td>{{ $userNames[$history->UPDATED_BY_USER_ID] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" style="text-align:center; color:#94a3b8;">No status history yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection