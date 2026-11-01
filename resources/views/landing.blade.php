@extends('layouts.guest')

@section('title', 'CoolClean')

@section('content')
<div style="background-image: url('{{ asset('images/bg_4.jpeg') }}'); background-size: cover; background-position: center; background-attachment: fixed;" class="min-h-screen">
<div class="max-w-6xl mx-auto px-6 py-12 sm:py-16">

    {{-- Hero: logo and intro on the left, laundry illustration on the right --}}
    <div class="flex flex-wrap items-center gap-10 mb-16 sm:mb-20">
        <div class="flex-[1_1_420px] min-w-0">
            <img src="{{ asset('images/logo.png') }}" alt="CoolClean logo"
                 class="w-32 h-32 sm:w-44 sm:h-44 object-contain mb-2 drop-shadow-[0_12px_20px_rgba(37,99,235,0.25)]">
            <h1 class="text-5xl sm:text-6xl font-extrabold tracking-tight text-blue-600 mb-4">CoolClean</h1>
            <p class="text-lg text-slate-600 leading-relaxed max-w-md mb-8">Book laundry pickup, track your order, and let CoolClean handle the rest.</p>
            <a href="{{ route('login') }}"
               class="inline-flex items-center gap-2 bg-[#4A5A7A] hover:bg-[#3b4862] text-white px-6 py-3 rounded-lg font-semibold shadow-[0_6px_16px_-6px_rgba(74,90,122,0.6)] transition">
                Admin Login
                <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
            </a>
        </div>

        <div class="flex-[1_1_420px] min-w-0 relative max-w-[540px] mx-auto">
            <svg role="img" aria-label="Laundry being washed, dried on a line and folded" viewBox="0 0 520 420" class="block w-full h-auto">
                <defs>
                    <clipPath id="cc-door"><circle cx="265" cy="275" r="38"/></clipPath>
                </defs>
                <circle cx="265" cy="225" r="190" fill="#DBEAFE" opacity="0.75"/>
                <circle cx="265" cy="225" r="150" fill="#EFF6FF" opacity="0.7"/>

                {{-- Clothesline --}}
                <path d="M30 58 Q260 112 490 58" fill="none" stroke="#94A3B8" stroke-width="2.5" stroke-linecap="round"/>
                <path d="M118 84 l22 -10 h40 l22 10 l16 24 -18 10 -8 -10 v56 h-64 v-56 l-8 10 -18 -10z" fill="#93C5FD" stroke="#2563EB" stroke-width="2" stroke-linejoin="round"/>
                <path d="M150 74 q10 12 20 0" fill="none" stroke="#2563EB" stroke-width="2"/>
                <rect x="136" y="70" width="6" height="14" rx="2" fill="#4A5A7A"/>
                <rect x="178" y="70" width="6" height="14" rx="2" fill="#4A5A7A"/>
                <rect x="300" y="92" width="54" height="70" rx="5" fill="#FDE68A" stroke="#D97706" stroke-width="2"/>
                <path d="M300 140 h54 M300 148 h54" stroke="#F59E0B" stroke-width="3"/>
                <rect x="306" y="86" width="6" height="14" rx="2" fill="#4A5A7A"/>
                <rect x="342" y="86" width="6" height="14" rx="2" fill="#4A5A7A"/>
                <path d="M398 80 v34 a12 12 0 0 0 12 12 h16 a8 8 0 0 0 0 -16 h-10 v-30z" fill="#FBCFE8" stroke="#DB2777" stroke-width="2" stroke-linejoin="round"/>
                <rect x="404" y="72" width="6" height="14" rx="2" fill="#4A5A7A"/>

                {{-- Washing machine --}}
                <rect x="190" y="168" width="150" height="190" rx="18" fill="#FFFFFF" stroke="#CBD5E1" stroke-width="2.5"/>
                <path d="M190 202 h150" stroke="#E2E8F0" stroke-width="2.5"/>
                <circle cx="212" cy="185" r="6" fill="#BFDBFE"/>
                <circle cx="232" cy="185" r="6" fill="#BFDBFE"/>
                <rect x="288" y="179" width="36" height="12" rx="3" fill="#2563EB"/>
                <circle cx="265" cy="275" r="52" fill="#F8FAFC" stroke="#4A5A7A" stroke-width="7"/>
                <circle cx="265" cy="275" r="38" fill="#DBEAFE"/>
                <g clip-path="url(#cc-door)">
                    <path d="M222 280 q11 -9 22 0 t22 0 t22 0 t22 0 v40 h-88z" fill="#60A5FA"/>
                    <circle cx="250" cy="292" r="9" fill="#FDE68A"/>
                    <circle cx="276" cy="298" r="8" fill="#FBCFE8"/>
                    <circle cx="262" cy="262" r="5" fill="#FFFFFF" opacity="0.9"/>
                    <circle cx="280" cy="270" r="3.5" fill="#FFFFFF" opacity="0.9"/>
                </g>
                <path d="M238 252 a34 34 0 0 1 22 -12" fill="none" stroke="#FFFFFF" stroke-width="4" stroke-linecap="round"/>

                {{-- Basket --}}
                <path d="M62 292 h112 l-12 66 h-88z" fill="#4A5A7A"/>
                <path d="M70 310 h96 M72 326 h92 M74 342 h88" stroke="#64748B" stroke-width="2"/>
                <path d="M74 292 q10 -26 30 -10 q8 -20 26 -6 q16 -18 32 10z" fill="#93C5FD"/>
                <circle cx="96" cy="282" r="9" fill="#FDE68A"/>
                <circle cx="146" cy="280" r="8" fill="#FBCFE8"/>

                {{-- Folded clothes --}}
                <rect x="364" y="334" width="112" height="24" rx="7" fill="#93C5FD" stroke="#2563EB" stroke-width="2"/>
                <rect x="370" y="310" width="100" height="24" rx="7" fill="#FDE68A" stroke="#D97706" stroke-width="2"/>
                <rect x="376" y="286" width="88" height="24" rx="7" fill="#FBCFE8" stroke="#DB2777" stroke-width="2"/>

                <path d="M44 360 h436" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round"/>

                {{-- Bubbles --}}
                <circle cx="176" cy="150" r="9" fill="#FFFFFF" stroke="#93C5FD" stroke-width="2"/>
                <circle cx="356" cy="200" r="12" fill="#FFFFFF" stroke="#93C5FD" stroke-width="2"/>
                <circle cx="372" cy="176" r="6" fill="#FFFFFF" stroke="#93C5FD" stroke-width="2"/>
                <circle cx="160" cy="214" r="7" fill="#FFFFFF" stroke="#93C5FD" stroke-width="2"/>
                <circle cx="430" cy="236" r="9" fill="#FFFFFF" stroke="#93C5FD" stroke-width="2"/>
            </svg>

            <div class="absolute left-0 bottom-[8%] flex items-center gap-2.5 px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl shadow-[0_10px_24px_-12px_rgba(15,23,42,0.25)]">
                <span class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                    <svg aria-hidden="true" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                </span>
                <div>
                    <p class="text-[13px] font-bold text-slate-800">Picked up</p>
                    <p class="text-xs text-slate-500">Now washing</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Services --}}
    <h2 class="text-xl sm:text-[22px] font-bold text-slate-800 mb-4">Our Services</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-12">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center">
                <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="13" r="4.5"/><path d="M8 6.5h.01M11 6.5h.01"/></svg>
            </span>
            <h3 class="font-bold text-slate-800 mt-3.5 mb-1.5">Wash</h3>
            <p class="text-sm text-slate-500">Everyday laundry pickup, washing, and return delivery for customers.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center">
                <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v2M12 19v2M5.6 5.6 7 7M17 17l1.4 1.4M3 12h2M19 12h2M5.6 18.4 7 17M17 7l1.4-1.4"/><circle cx="12" cy="12" r="4"/></svg>
            </span>
            <h3 class="font-bold text-slate-800 mt-3.5 mb-1.5">Dry</h3>
            <p class="text-sm text-slate-500">Drying service for paid bookings with progress updates from driver to customer.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <span class="w-9 h-9 rounded-lg bg-slate-100 flex items-center justify-center">
                    <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 8h16M4 12h16M4 16h16"/></svg>
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">Coming soon</span>
            </div>
            <h3 class="font-bold text-slate-800 mt-3.5 mb-1.5">Folding</h3>
            <p class="text-sm text-slate-500">Planned service, not available for booking yet.</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <div class="flex items-center justify-between">
                <span class="w-9 h-9 rounded-lg bg-slate-100 flex items-center justify-center">
                    <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="#64748B" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17h15a3 3 0 0 0 3-3V9H9a6 6 0 0 0-6 6z"/><path d="M12 9V6h6"/></svg>
                </span>
                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-xs font-semibold">Coming soon</span>
            </div>
            <h3 class="font-bold text-slate-800 mt-3.5 mb-1.5">Ironing</h3>
            <p class="text-sm text-slate-500">Planned service, not available for booking yet.</p>
        </div>
    </div>

    {{-- How it works --}}
    <h2 class="text-xl sm:text-[22px] font-bold text-slate-800 mb-4">How It Works</h2>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
        @foreach ([
            ['Book From Mobile', 'Customer selects service, pickup address, and preferred time.'],
            ['Driver Pickup', 'Driver accepts the paid booking and collects the clothes.'],
            ['Status Tracking', 'Customer follows washing, drying, returning, and completed status.'],
            ['Admin Monitoring', 'Admin monitors bookings, drivers, customers, services, and reports.'],
        ] as [$step, $text])
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                <span class="w-7 h-7 rounded-full bg-blue-600 text-white flex items-center justify-center text-[13px] font-bold">{{ $loop->iteration }}</span>
                <h3 class="font-bold text-slate-800 mt-3.5 mb-1.5">{{ $step }}</h3>
                <p class="text-sm text-slate-500">{{ $text }}</p>
            </div>
        @endforeach
    </div>

    <div class="flex items-center gap-4 bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
        <span class="w-9 h-9 shrink-0 rounded-lg bg-blue-50 flex items-center justify-center">
            <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
        </span>
        <div class="min-w-0">
            <h3 class="font-bold text-slate-800 mb-1">Track Order</h3>
            <p class="text-sm text-slate-500">Customers can track paid bookings in the mobile app while admins monitor every status from the web dashboard.</p>
        </div>
    </div>

    <p class="mt-10 text-center text-[13px] text-slate-500">&copy; {{ date('Y') }} CoolClean</p>

</div>
</div>
@endsection
