@extends('layouts.guest')

@section('title', 'Admin Login - CoolClean')

@section('content')
<div class="min-h-screen p-6 flex flex-col" style="background: linear-gradient(180deg, #e0f2fe 0%, #ffffff 60%);">

    {{-- Back to landing, top-left of the page --}}
    <a href="{{ route('landing') }}" class="self-start inline-flex items-center gap-2 text-blue-600 font-bold text-lg hover:text-blue-700 transition">
        <span>&larr;</span>
        <img src="{{ asset('images/logo.png') }}" alt="CoolClean" class="w-7 h-7 object-contain">
        <span>CoolClean</span>
    </a>

    <div class="flex-1 flex items-center justify-center py-6">
        <div class="bg-white rounded-[20px] shadow-[0_24px_48px_-20px_rgba(15,23,42,0.22)] w-full max-w-[960px] grid grid-cols-1 md:grid-cols-2 overflow-hidden">

            {{-- Left side: messaging --}}
            <div class="p-8 sm:p-11 flex flex-col justify-center bg-blue-50 bg-cover bg-center"
                 style="background-image: url('{{ asset('images/login-bubbles.jpg') }}');">
                <img src="{{ asset('images/logo.png') }}" alt="CoolClean logo"
                     class="w-20 h-20 sm:w-28 sm:h-28 object-contain mb-5 drop-shadow-[0_10px_16px_rgba(37,99,235,0.22)]">
                <h2 class="text-2xl sm:text-[28px] font-extrabold tracking-tight text-slate-800 mb-3">Secure admin access</h2>
                <p class="text-[15px] leading-relaxed text-slate-600">
                    Only authorized administrators can access booking, customer, driver, payment, and report information.
                </p>
                <ul class="mt-6 space-y-2.5 text-sm text-slate-700">
                    @foreach (['Monitor bookings and live status', 'Approve and manage drivers', 'Track payments and payouts'] as $point)
                        <li class="flex items-center gap-2.5">
                            <span class="w-[22px] h-[22px] rounded-full bg-white flex items-center justify-center">
                                <svg aria-hidden="true" class="w-[13px] h-[13px]" viewBox="0 0 24 24" fill="none" stroke="#2563EB" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg>
                            </span>
                            {{ $point }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Right side: form --}}
            <div class="p-8 sm:p-11 flex flex-col justify-center">
                <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Sign in</h1>
                <p class="text-[15px] text-slate-500 mt-2">Welcome back. Enter your admin details to continue.</p>

                @if ($errors->any())
                    <div class="mt-5 flex items-center gap-2.5 bg-red-50 border border-red-200 text-red-700 text-sm px-3 py-2.5 rounded-lg">
                        <svg aria-hidden="true" class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.submit') }}" class="mt-5 space-y-[18px]">
                    @csrf
                    <div>
                        <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email</label>
                        <div class="relative">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] absolute left-3.5 top-[15px]" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" placeholder="admin@example.com"
                                   class="w-full h-12 border border-slate-300 rounded-xl pl-[42px] pr-3.5 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   required autofocus>
                        </div>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
                        <div class="relative">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] absolute left-3.5 top-[15px]" viewBox="0 0 24 24" fill="none" stroke="#94A3B8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                            <input type="password" name="password" id="password" placeholder="Enter your password"
                                   class="w-full h-12 border border-slate-300 rounded-xl pl-[42px] pr-12 focus:outline-none focus:ring-2 focus:ring-blue-500"
                                   required>
                            <button type="button" id="toggle-password" onclick="togglePassword()" aria-label="Show password"
                                    class="absolute top-0.5 right-0.5 w-11 h-11 rounded-lg text-slate-500 hover:text-slate-700 flex items-center justify-center">
                                <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit"
                            class="w-full h-[50px] mt-1 bg-[#4A5A7A] hover:bg-[#3b4862] text-white rounded-xl font-bold flex items-center justify-center gap-2 shadow-[0_8px_18px_-8px_rgba(74,90,122,0.7)] transition">
                        Sign in
                        <svg aria-hidden="true" class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>
                    </button>
                </form>

                <p class="mt-6 pt-4 border-t border-slate-100 text-[13px] text-slate-500">Forgot your password? Ask a super admin to reset it.</p>
            </div>

        </div>
    </div>
</div>

<script>
    function togglePassword() {
        const input = document.getElementById('password');
        const button = document.getElementById('toggle-password');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    }
</script>
@endsection
