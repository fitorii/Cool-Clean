@extends('layouts.admin')

@section('title', 'Reports - CoolClean')

@section('content')
@php
    $stars = function ($value) {
        $full = max(0, min(5, (int) round((float) $value)));
        return str_repeat('★', $full) . str_repeat('☆', 5 - $full);
    };
    // The first three cards follow the tab: Driver Feedback shows what drivers rated customers,
    // every other tab shows what customers rated drivers.
    $onFeedback = $tab === 'customer_reviews';
    $onApp = $tab === 'app_ratings';
    $cardAverage = $onApp ? $summary['app_average'] : ($onFeedback ? $summary['customer_average'] : $summary['average']);
    $cardReviews = $onApp ? $summary['app_reviews'] : ($onFeedback ? $summary['customer_reviews'] : $summary['reviews']);
    $cardLow = $onApp ? $summary['app_low_ratings'] : ($onFeedback ? $summary['customer_low_ratings'] : $summary['low_ratings']);
    $labelAverage = $onApp ? 'Average App Rating' : ($onFeedback ? 'Average Customer Rating' : 'Average Driver Rating');
    $labelReviews = $onApp ? 'Total App Ratings' : ($onFeedback ? 'Total Feedback' : 'Total Reviews');
    $tabs = ['app_ratings' => 'App Ratings', 'reviews' => 'Customer Reviews', 'customer_reviews' => 'Driver Feedback', 'reports' => 'Problem Reports', 'drivers' => 'Driver Ratings'];
@endphp
<h1 class="text-3xl font-bold text-slate-800">Reports</h1>
<p class="text-slate-500 mt-1 mb-6">Customer reviews, problem reports from customers and drivers, and driver star ratings.</p>

@if (session('status'))
    <div class="mb-4 rounded-lg bg-green-50 border border-green-200 px-4 py-3 text-sm text-green-700">{{ session('status') }}</div>
@endif

{{-- Summary --}}
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-xl shadow p-5">
        <p class="text-xs uppercase font-semibold text-slate-400">{{ $labelAverage }}</p>
        <p class="text-2xl font-bold text-slate-800 mt-1">{{ $cardAverage ? number_format($cardAverage, 1) : '-' }} <span class="text-amber-400 text-lg">★</span></p>
    </div>
    <div class="bg-white rounded-xl shadow p-5">
        <p class="text-xs uppercase font-semibold text-slate-400">{{ $labelReviews }}</p>
        <p class="text-2xl font-bold text-slate-800 mt-1">{{ $cardReviews }}</p>
    </div>
    <div class="bg-white rounded-xl shadow p-5">
        <p class="text-xs uppercase font-semibold text-slate-400">Low Ratings (1–2★)</p>
        <p class="text-2xl font-bold {{ $cardLow ? 'text-red-600' : 'text-slate-800' }} mt-1">{{ $cardLow }}</p>
    </div>
    <div class="bg-white rounded-xl shadow p-5">
        <p class="text-xs uppercase font-semibold text-slate-400">Unresolved Reports</p>
        <p class="text-2xl font-bold {{ $summary['open_reports'] ? 'text-orange-600' : 'text-slate-800' }} mt-1">{{ $summary['open_reports'] }}</p>
    </div>
</div>

{{-- Tabs --}}
<div class="flex gap-1 border-b border-slate-200 mb-4 overflow-x-auto">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('admin.reports', ['tab' => $key]) }}"
           class="px-4 py-2.5 text-sm font-semibold whitespace-nowrap border-b-2 -mb-px transition {{ $tab === $key ? 'border-[#4A5A7A] text-[#3C4A63]' : 'border-transparent text-slate-400 hover:text-slate-600' }}">
            {{ $label }}
            @if ($key === 'reports' && $summary['open_reports'])
                <span class="ml-1 inline-block px-1.5 py-0.5 text-xs rounded-full bg-red-100 text-red-600 font-bold">{{ $summary['open_reports'] }}</span>
            @endif
        </a>
    @endforeach
</div>

@if ($tab === 'reviews')
    <form method="GET" class="mb-4 flex items-center gap-2 text-sm">
        <input type="hidden" name="tab" value="reviews">
        <label class="text-slate-500">Stars:</label>
        <select name="stars" onchange="this.form.submit()" class="border border-slate-200 rounded-lg px-3 py-1.5 bg-white">
            <option value="">All</option>
            @for ($i = 5; $i >= 1; $i--)
                <option value="{{ $i }}" @selected(request('stars') == $i)>{{ $i }} star{{ $i > 1 ? 's' : '' }}</option>
            @endfor
        </select>
    </form>

    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full text-sm text-left">
            <thead>
                <tr class="text-slate-400 uppercase text-xs bg-slate-50 border-b border-slate-100">
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Booking</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Customer</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Driver</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Rating</th>
                    <th class="py-3 px-5 font-semibold">Comment</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Rated At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reviews as $review)
                    <tr class="hover:bg-slate-50 transition align-top">
                        <td class="py-3 px-5 font-medium whitespace-nowrap">
                            <a href="{{ route('admin.bookings.show', $review->ID) }}" class="text-blue-600 hover:underline">{{ $review->BOOKING_NO }}</a>
                        </td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ $review->customer->user->FULL_NAME ?? '-' }}</td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ $review->driver->user->FULL_NAME ?? '-' }}</td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <span class="text-amber-400 tracking-tight">{{ $stars($review->CUSTOMER_RATING) }}</span>
                            <span class="text-slate-500 ml-1">{{ $review->CUSTOMER_RATING }}/5</span>
                        </td>
                        <td class="py-3 px-5 text-slate-600 min-w-[16rem]">{{ $review->CUSTOMER_COMMENT ?: '-' }}</td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ $review->RATED_AT?->format('d M Y, h:i A') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">No customer reviews yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if ($tab === 'customer_reviews')
    <p class="text-sm text-slate-500 mb-3">Ratings drivers gave customers after finishing a job.
        @if ($summary['customer_reviews']) Average: <strong>{{ number_format($summary['customer_average'], 1) }}</strong> ★ from {{ $summary['customer_reviews'] }} rating(s). @endif
    </p>
    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full text-sm text-left">
            <thead>
                <tr class="text-slate-400 uppercase text-xs bg-slate-50 border-b border-slate-100">
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Booking</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Driver</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Customer</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Rating</th>
                    <th class="py-3 px-5 font-semibold">Comment</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Rated At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($customerReviews as $review)
                    <tr class="hover:bg-slate-50 transition align-top">
                        <td class="py-3 px-5 font-medium whitespace-nowrap">
                            <a href="{{ route('admin.bookings.show', $review->ID) }}" class="text-blue-600 hover:underline">{{ $review->BOOKING_NO }}</a>
                        </td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ $review->driver->user->FULL_NAME ?? '-' }}</td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ $review->customer->user->FULL_NAME ?? '-' }}</td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <span class="text-amber-400 tracking-tight">{{ $stars($review->DRIVER_RATING) }}</span>
                            <span class="text-slate-500 ml-1">{{ $review->DRIVER_RATING }}/5</span>
                        </td>
                        <td class="py-3 px-5 text-slate-600 min-w-[16rem]">{{ $review->DRIVER_COMMENT ?: '-' }}</td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ $review->DRIVER_RATED_AT?->format('d M Y, h:i A') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">No driver feedback yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if ($tab === 'app_ratings')
    <p class="text-sm text-slate-500 mb-3">Ratings customers gave the CoolClean app. Customers can rate the app after their first completed order.</p>
    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full text-sm text-left">
            <thead>
                <tr class="text-slate-400 uppercase text-xs bg-slate-50 border-b border-slate-100">
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Customer</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Rating</th>
                    <th class="py-3 px-5 font-semibold">Comment</th>
                    <th class="py-3 px-5 font-semibold whitespace-nowrap">Rated At</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($appRatings as $appRating)
                    <tr class="hover:bg-slate-50 transition align-top">
                        <td class="py-3 px-5 font-medium whitespace-nowrap">{{ $appRating->user->FULL_NAME ?? '-' }}</td>
                        <td class="py-3 px-5 whitespace-nowrap">
                            <span class="text-amber-400 tracking-tight">{{ $stars($appRating->RATING) }}</span>
                            <span class="text-slate-500 ml-1">{{ $appRating->RATING }}/5</span>
                        </td>
                        <td class="py-3 px-5 text-slate-600 min-w-[16rem]">{{ $appRating->COMMENT ?: '-' }}</td>
                        <td class="py-3 px-5 text-slate-500 whitespace-nowrap">{{ ($appRating->UPDATED_AT ?? $appRating->CREATED_AT)?->format('d M Y, h:i A') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-8 text-center text-slate-400">No app ratings yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

@if ($tab === 'reports')
    <form method="GET" class="mb-4 flex flex-wrap items-center gap-2 text-sm">
        <input type="hidden" name="tab" value="reports">
        <label class="text-slate-500">From:</label>
        <select name="role" onchange="this.form.submit()" class="border border-slate-200 rounded-lg px-3 py-1.5 bg-white">
            <option value="">Everyone</option>
            <option value="CUSTOMER" @selected($reportRole === 'CUSTOMER')>Customers</option>
            <option value="DRIVER" @selected($reportRole === 'DRIVER')>Drivers</option>
        </select>
        <label class="text-slate-500 ml-2">Status:</label>
        <select name="status" onchange="this.form.submit()" class="border border-slate-200 rounded-lg px-3 py-1.5 bg-white">
            <option value="">All</option>
            @foreach (\App\Models\Report::STATUSES as $s)
                <option value="{{ $s }}" @selected($reportStatus === $s)>{{ str_replace('_', ' ', $s) }}</option>
            @endforeach
        </select>
    </form>

    <div class="space-y-4">
        @forelse ($reports as $report)
            @php
                $badge = ['OPEN' => 'bg-orange-100 text-orange-700', 'IN_REVIEW' => 'bg-blue-100 text-blue-700', 'RESOLVED' => 'bg-green-100 text-green-700'][$report->STATUS] ?? 'bg-slate-100 text-slate-500';
                $roleBadge = $report->REPORTER_ROLE === 'DRIVER' ? 'bg-indigo-100 text-indigo-700' : 'bg-teal-100 text-teal-700';
            @endphp
            <div class="bg-white rounded-xl shadow p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs text-slate-400">#{{ $report->ID }}</span>
                            <h3 class="font-semibold text-slate-800">{{ $report->SUBJECT }}</h3>
                            <span class="px-2 py-0.5 text-xs font-semibold rounded-full {{ $badge }}">{{ str_replace('_', ' ', $report->STATUS) }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1">
                            <span class="px-1.5 py-0.5 rounded font-semibold {{ $roleBadge }}">{{ $report->REPORTER_ROLE }}</span>
                            {{ $report->reporter->FULL_NAME ?? 'Unknown user' }}
                            @if ($report->reporter?->PHONE) · {{ $report->reporter->PHONE }} @endif
                            · {{ ucfirst(strtolower($report->CATEGORY)) }}
                            @if ($report->booking)
                                · <a href="{{ route('admin.bookings.show', $report->booking->ID) }}" class="text-blue-600 hover:underline">{{ $report->booking->BOOKING_NO }}</a>
                            @endif
                            · {{ $report->CREATED_AT?->format('d M Y, h:i A') }}
                        </p>
                    </div>
                </div>

                <p class="text-sm text-slate-700 mt-3 whitespace-pre-line">{{ $report->DESCRIPTION }}</p>

                @if ($report->HAS_PHOTO)
                    <div class="mt-3 w-20 text-center">
                        <a href="{{ route('admin.reports.photo', $report->ID) }}" target="_blank" title="Open full size">
                            <img src="{{ route('admin.reports.photo', $report->ID) }}" alt="Photo attached to report #{{ $report->ID }}" loading="lazy"
                                 class="h-14 w-20 object-cover rounded border border-slate-200 hover:ring-2 hover:ring-blue-400">
                        </a>
                        <span class="block text-[10px] text-slate-500 leading-tight mt-0.5">Photo</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.reports.update', $report->ID) }}" class="mt-4 pt-4 border-t border-slate-100 flex flex-col sm:flex-row gap-2 text-sm">
                    @csrf
                    <select name="status" class="border border-slate-200 rounded-lg px-3 py-2 bg-white sm:w-40">
                        @foreach (\App\Models\Report::STATUSES as $s)
                            <option value="{{ $s }}" @selected($report->STATUS === $s)>{{ str_replace('_', ' ', $s) }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="admin_remarks" value="{{ $report->ADMIN_REMARKS }}" maxlength="1000" placeholder="Admin remarks (optional)"
                           class="flex-1 border border-slate-200 rounded-lg px-3 py-2">
                    <button class="px-4 py-2 rounded-lg text-white font-semibold" style="background-color: #4A5A7A;">Save</button>
                </form>
                @if ($report->handledBy)
                    <p class="text-xs text-slate-400 mt-2">Last updated by {{ $report->handledBy->FULL_NAME }} · {{ $report->UPDATED_AT?->format('d M Y, h:i A') }}</p>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-xl shadow py-8 text-center text-slate-400 text-sm">No reports found.</div>
        @endforelse
    </div>
@endif

@if ($tab === 'drivers')
    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full text-sm text-left whitespace-nowrap">
            <thead>
                <tr class="text-slate-400 uppercase text-xs bg-slate-50 border-b border-slate-100">
                    <th class="py-3 px-5 font-semibold">#</th>
                    <th class="py-3 px-5 font-semibold">Driver</th>
                    <th class="py-3 px-5 font-semibold">Vehicle</th>
                    <th class="py-3 px-5 font-semibold">Average Stars</th>
                    <th class="py-3 px-5 font-semibold">Reviews</th>
                    <th class="py-3 px-5 font-semibold">Completed Jobs</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($drivers as $i => $driver)
                    <tr class="hover:bg-slate-50 transition">
                        <td class="py-3 px-5 text-slate-400">{{ $i + 1 }}</td>
                        <td class="py-3 px-5 font-medium text-slate-700">{{ $driver->user->FULL_NAME ?? '-' }}</td>
                        <td class="py-3 px-5 text-slate-500">{{ trim(($driver->VEHICLE_TYPE ?? '') . ' ' . ($driver->VEHICLE_PLATE ?? '')) ?: '-' }}</td>
                        <td class="py-3 px-5">
                            @if ($driver->RATING_COUNT)
                                <span class="text-amber-400 tracking-tight">{{ $stars($driver->AVG_RATING) }}</span>
                                <span class="text-slate-700 font-semibold ml-1">{{ number_format($driver->AVG_RATING, 1) }}</span>
                            @else
                                <span class="text-slate-400">No ratings yet</span>
                            @endif
                        </td>
                        <td class="py-3 px-5 text-slate-500">{{ $driver->RATING_COUNT }}</td>
                        <td class="py-3 px-5 text-slate-500">{{ $driver->COMPLETED_COUNT }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">No drivers found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection