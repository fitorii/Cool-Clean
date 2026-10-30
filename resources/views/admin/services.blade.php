@extends('layouts.admin')

@section('title', 'Services - CoolClean')

@section('content')
<h1 class="text-3xl font-bold text-slate-800">Service Management</h1>
<p class="text-slate-500 mt-1 mb-6">Set each service's cost for 1 bag (what the driver pays) and turn services on (Active) or off (Inactive) for customers.</p>

@if (session('status'))
    <div class="bg-green-50 text-green-700 text-sm p-3 rounded-lg mb-4">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="bg-red-50 text-red-600 text-sm p-3 rounded-lg mb-4">
        {{ $errors->first() }}
    </div>
@endif

<div class="bg-white rounded-xl shadow p-6 mb-6">
    <h2 class="text-lg font-bold text-slate-800 mb-2">Pricing &amp; Earning Settings</h2>
    <p class="text-sm text-slate-500 mb-4">
        Customer enters the number of bags. Laundry price = bags x driver's cost per bag + markup %. The extra (price - cost) is split between admin and driver.
        The driver always receives the full laundry cost back. Service fee is split between admin and driver. Delivery fee goes 100% to the driver.
    </p>

    <form method="POST" action="{{ route('admin.services.settings') }}" class="flex flex-wrap items-end gap-4">
        @csrf
        @php
            $fields = [
                ['markup_percent', 'Markup on laundry cost (%)'],
                ['revenue_admin_share', 'Markup revenue: admin share (%)'],
                ['service_fee', 'Service fee (RM)'],
                ['service_fee_admin_share', 'Service fee: admin share (%)'],
                ['delivery_fee', 'Delivery fee (RM, 100% driver)'],
                ['bag_weight_kg', 'Weight of 1 bag (kg)'],
            ];
        @endphp
        @foreach ($fields as [$name, $label])
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">{{ $label }}</label>
                <input type="number" step="0.01" min="0" name="{{ $name }}" value="{{ old($name, $s[$name]) }}"
                       class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-40 focus:outline-none focus:ring-2 focus:ring-blue-500">
            </div>
        @endforeach
        <button type="submit" class="bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-slate-800 transition">
            Save Pricing Settings
        </button>
    </form>
    <p class="text-xs text-slate-400 mt-3">Driver share of markup = 100 - admin share. Driver share of service fee = 100 - admin share.</p>
</div>

<div class="flex items-center justify-between mb-3">
    <h2 class="text-lg font-bold text-slate-800">Services</h2>
    <button type="button" onclick="document.getElementById('add-service-box').classList.toggle('hidden')"
            class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700 transition">+ Add Service</button>
</div>

<div id="add-service-box" class="bg-white rounded-xl shadow p-5 mb-4 {{ $errors->has('service_name') || $errors->has('cost_per_bag') || $errors->has('description') ? '' : 'hidden' }}">
    <h3 class="font-bold text-slate-800 mb-3">New service</h3>
    <form method="POST" action="{{ route('admin.services.store') }}" class="flex flex-wrap items-end gap-4">
        @csrf
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Service name</label>
            <input type="text" name="service_name" value="{{ old('service_name') }}" required maxlength="100" placeholder="e.g. Ironing"
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-56 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Description</label>
            <input type="text" name="description" value="{{ old('description') }}" maxlength="255" placeholder="Short description for customers"
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-72 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Driver's cost for 1 bag (RM)</label>
            <input type="number" step="0.01" min="0" name="cost_per_bag" value="{{ old('cost_per_bag') }}" required
                   class="border border-slate-300 rounded-lg px-3 py-2 text-sm w-40 focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>
        <div>
            <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
            <select name="status" class="border border-slate-300 rounded-lg px-3 py-2 text-sm">
                <option value="ACTIVE">Active (Online)</option>
                <option value="INACTIVE">Inactive (Offline)</option>
            </select>
        </div>
        <button type="submit" class="bg-slate-900 text-white px-5 py-2 rounded-lg text-sm font-semibold hover:bg-slate-800 transition">Add Service</button>
    </form>
</div>

<div class="space-y-4">
    @forelse ($services as $service)
        @php
            $isActive = strtoupper($service->STATUS) === 'ACTIVE';
            $custPrice = round($service->COST_PER_BAG * (1 + $s['markup_percent'] / 100), 2);
        @endphp
        <div class="bg-white rounded-xl shadow p-5">
            <form method="POST" action="{{ route('admin.services.update', $service->ID) }}">
                @csrf
                <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                    <div>
                        <div class="font-bold text-slate-800">{{ $service->SERVICE_NAME }}</div>
                        <div class="text-xs text-slate-500">{{ $service->DESCRIPTION }}</div>
                    </div>
                    <div class="flex items-center gap-3">
                        <select name="status" class="border rounded-lg px-3 py-1.5 text-sm font-semibold {{ $isActive ? 'border-green-300 bg-green-50 text-green-700' : 'border-slate-300 bg-slate-50 text-slate-500' }}">
                            <option value="ACTIVE" {{ $isActive ? 'selected' : '' }}>Active (Online)</option>
                            <option value="INACTIVE" {{ $isActive ? '' : 'selected' }}>Inactive (Offline)</option>
                        </select>
                        <button type="submit" class="bg-slate-900 text-white px-4 py-1.5 rounded-lg text-sm font-semibold hover:bg-slate-800 transition">Save</button>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-sm">
                    <span class="text-slate-600">Driver's cost for 1 bag (about {{ rtrim(rtrim(number_format($s['bag_weight_kg'], 1), '0'), '.') }} kg):</span>
                    <span class="text-slate-500">RM</span>
                    <input type="number" step="0.01" min="0" name="cost_per_bag" value="{{ old('cost_per_bag', number_format($service->COST_PER_BAG, 2, '.', '')) }}"
                           class="border border-slate-300 rounded-lg px-3 py-1.5 w-28 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <span class="text-xs text-slate-400">Customer pays RM {{ number_format($custPrice, 2) }} per bag (cost + {{ $s['markup_percent'] }}% markup)</span>
                </div>
            </form>
        </div>
    @empty
        <div class="bg-white rounded-xl shadow p-8 text-center text-slate-400">No services found in database.</div>
    @endforelse
</div>
@endsection