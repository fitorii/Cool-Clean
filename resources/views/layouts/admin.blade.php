<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'CoolClean')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        /* Phones and tablets: the menu slides in over the page. */
        @media (max-width: 1023px) {
            aside { position: fixed; inset: 0 auto 0 0; z-index: 40; transform: translateX(-100%); transition: transform .2s; }
            .sidebar-open aside { transform: none; }
            .sidebar-open #menu-overlay { display: block; }
            #menu-open { display: inline-flex; }
        }
        /* Desktop: the menu sits beside the page and can be hidden. */
        @media (min-width: 1024px) {
            .sidebar-collapsed aside { display: none; }
            .sidebar-collapsed #menu-open { display: inline-flex; }
        }
    </style>
    <script>
        // Apply the saved menu state before the page draws, so the menu does not flash open.
        try { if (localStorage.getItem('sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed'); } catch (e) {}

        function toggleSidebar() {
            if (window.matchMedia('(max-width: 1023px)').matches) {
                document.documentElement.classList.toggle('sidebar-open');
                return;
            }
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            try { localStorage.setItem('sidebar', collapsed ? 'collapsed' : 'open'); } catch (e) {}
        }
    </script>
</head>
<body class="bg-slate-50 min-h-screen flex">

    <aside class="w-64 shrink-0 text-white flex flex-col" style="background-color: #4A5A7A;">

        {{-- Logo area --}}
        <div class="p-6 flex items-center gap-3" style="background-color: #3C4A63;">
            <div class="bg-white rounded-xl p-1.5 shadow-md">
                <img src="{{ asset('images/logo.png') }}" alt="CoolClean" class="w-9 h-9 object-contain">
            </div>
            <span class="text-xl font-bold tracking-tight">CoolClean</span>
            <button type="button" onclick="toggleSidebar()" title="Hide menu" class="ml-auto p-1.5 rounded-md text-white/75 hover:text-white hover:bg-white/15 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
        </div>

        {{-- Language switcher --}}
        <div class="p-4 flex gap-2" style="background-color: #3C4A63;">
            <form method="POST" action="{{ route('language.switch', 'english') }}">
                @csrf
                <button class="text-xs font-semibold px-2.5 py-1 rounded-md transition {{ app()->getLocale() === 'english' ? 'bg-white text-[#3C4A63]' : 'bg-white/15 text-white hover:bg-white/25' }}">EN</button>
            </form>
            <form method="POST" action="{{ route('language.switch', 'malay') }}">
                @csrf
                <button class="text-xs font-semibold px-2.5 py-1 rounded-md transition {{ app()->getLocale() === 'malay' ? 'bg-white text-[#3C4A63]' : 'bg-white/15 text-white hover:bg-white/25' }}">MY</button>
            </form>
        </div>

        {{-- Nav --}}
        <nav class="flex-1 px-3 py-4 space-y-0.5 text-sm overflow-y-auto">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.dashboard') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.dashboard')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.dashboard') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.dashboard') }}
            </a>
            <a href="{{ route('admin.bookings') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.bookings') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.bookings')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.bookings') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.bookings') }}
            </a>
            <a href="{{ route('admin.customers') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.customers') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.customers')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.customers') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.customers') }}
            </a>
            <a href="{{ route('admin.drivers') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.drivers') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.drivers')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.drivers') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.drivers') }}
            </a>
            <a href="{{ route('admin.live-operations') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.live-operations') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.live-operations')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.live-operations') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.live_operations') }}
            </a>
            <a href="{{ route('admin.live-operations-new') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.live-operations-new') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.live-operations-new')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.live-operations-new') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.live_operations_new') }}
            </a>
            <a href="{{ route('admin.services') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.services') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.services')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.services') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.services') }}
            </a>
            <a href="{{ route('admin.laundry-locations') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.laundry-locations') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.laundry-locations')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.laundry-locations') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.laundry_locations') }}
            </a>
            <a href="{{ route('admin.payments') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.payments') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.payments')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.payments') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.payments') }}
            </a>
            <a href="{{ route('admin.driver-payouts') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.driver-payouts') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.driver-payouts')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.driver-payouts') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.driver_payouts') }}
            </a>
            <a href="{{ route('admin.admin-users') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.admin-users') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.admin-users')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.admin-users') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.admin_users') }}
            </a>
            <a href="{{ route('admin.change-password') }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg transition {{ request()->routeIs('admin.change-password') ? 'font-semibold shadow-sm' : 'text-white/75 hover:text-white' }}" @if(request()->routeIs('admin.change-password')) style="background-color: #2F3B52;" @else onmouseover="this.style.backgroundColor='#3C4A63'" onmouseout="this.style.backgroundColor='transparent'" @endif>
                <span class="w-1.5 h-1.5 rounded-full {{ request()->routeIs('admin.change-password') ? 'bg-white' : 'bg-white/40' }}"></span>
                {{ __('nav.change_password') }}
            </a>

            <form method="POST" action="{{ route('logout') }}" class="pt-1">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-red-200 hover:bg-red-500/20 transition text-left">
                    <span class="w-1.5 h-1.5 rounded-full bg-red-300"></span>
                    {{ __('nav.logout') }}
                </button>
            </form>
        </nav>
    </aside>

    <div id="menu-overlay" onclick="toggleSidebar()" class="hidden fixed inset-0 z-30 bg-black/40"></div>

    <main class="flex-1 min-w-0 p-4 sm:p-8">
        <button type="button" id="menu-open" onclick="toggleSidebar()" class="hidden items-center gap-2 mb-4 px-3 py-2 rounded-lg text-sm font-semibold text-white shadow-sm" style="background-color: #4A5A7A;">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            Menu
        </button>
        @yield('content')
    </main>

</body>
</html>