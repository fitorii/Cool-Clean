@extends('layouts.admin')

@section('title', 'Drivers - CoolClean')

@section('content')
<h1 class="text-3xl font-bold text-slate-800">Driver Management</h1>
<p class="text-slate-500 mt-1 mb-6">View registered drivers, check their uploaded documents (click a photo to enlarge), then approve or reject.</p>

@if (session('error'))
    <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 text-red-700 text-sm font-medium">
        {{ session('error') }}
    </div>
@endif

@if (session('status'))
    <div class="mb-4 px-4 py-3 rounded-lg bg-green-50 text-green-700 text-sm font-medium">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-4 px-4 py-3 rounded-lg bg-red-50 text-red-700 text-sm font-medium">
        {{ $errors->first() }}
    </div>
@endif

@php
    $docLabels = ['IC' => 'IC / Passport', 'LICENCE' => 'Driving licence', 'VEHICLE' => 'Vehicle registration'];
    $pendingDrivers = $drivers->filter(fn($d) => strtoupper($d->user->STATUS ?? '') === 'PENDING_APPROVAL');
    $otherDrivers = $drivers->reject(fn($d) => strtoupper($d->user->STATUS ?? '') === 'PENDING_APPROVAL');
@endphp

@if ($pendingDrivers->count() > 0)
<h2 class="text-lg font-semibold text-slate-700 mb-3">Pending Approval ({{ $pendingDrivers->count() }})</h2>
<div class="bg-white rounded-xl shadow overflow-x-auto mb-8">
    <table class="w-full text-sm text-left">
        <thead>
            <tr class="text-slate-400 uppercase text-xs bg-slate-50 border-b border-slate-100">
                <th class="py-3 px-5 font-semibold">Name</th>
                <th class="py-3 px-5 font-semibold">Email</th>
                <th class="py-3 px-5 font-semibold">Phone</th>
                <th class="py-3 px-5 font-semibold">Vehicle</th>
                <th class="py-3 px-5 font-semibold">Service Address</th>
                <th class="py-3 px-5 font-semibold">Documents</th>
                <th class="py-3 px-5 font-semibold text-right">Action</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @foreach ($pendingDrivers as $driver)
                <tr class="hover:bg-amber-50/50 transition">
                    <td class="py-3 px-5">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-xs font-bold uppercase">
                                {{ substr($driver->user->FULL_NAME ?? '-', 0, 1) }}
                            </div>
                            <span class="font-medium text-slate-700">{{ $driver->user->FULL_NAME ?? '-' }}</span>
                        </div>
                    </td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->user->EMAIL ?? '-' }}</td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->user->PHONE ?? '-' }}</td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->VEHICLE_TYPE ?? '-' }} ({{ $driver->VEHICLE_PLATE ?? '-' }})</td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->SERVICE_ADDRESS ?? '-' }}, {{ $driver->SERVICE_CITY ?? '-' }}</td>
                    <td class="py-3 px-5">
                        @include('admin.partials.driver-documents', ['userId' => $driver->user->ID])
                    </td>
                    <td class="py-3 px-5 text-right whitespace-nowrap">
                        <form method="POST" action="{{ route('admin.drivers.approve', $driver->user->ID) }}" class="inline">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-green-600 text-white hover:bg-green-700">Approve</button>
                        </form>
                        <form method="POST" action="{{ route('admin.drivers.reject', $driver->user->ID) }}" class="inline" onsubmit="return confirm('Reject this driver application?');">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-red-50 text-red-600 hover:bg-red-100">Reject</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif

<h2 class="text-lg font-semibold text-slate-700 mb-3">All Drivers</h2>
<div class="bg-white rounded-xl shadow overflow-x-auto">
    <table class="w-full text-sm text-left">
        <thead>
            <tr class="text-slate-400 uppercase text-xs bg-slate-50 border-b border-slate-100">
                <th class="py-3 px-5 font-semibold">Name</th>
                <th class="py-3 px-5 font-semibold">Email</th>
                <th class="py-3 px-5 font-semibold">Phone</th>
                <th class="py-3 px-5 font-semibold">Status</th>
                <th class="py-3 px-5 font-semibold">Availability</th>
                <th class="py-3 px-5 font-semibold">Rating</th>
                <th class="py-3 px-5 font-semibold">Vehicle Type</th>
                <th class="py-3 px-5 font-semibold">Vehicle Plate</th>
                <th class="py-3 px-5 font-semibold">Service City</th>
                <th class="py-3 px-5 font-semibold">Documents</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse ($otherDrivers as $driver)
                <tr class="hover:bg-slate-50 transition">
                    <td class="py-3 px-5">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-xs font-bold uppercase">
                                {{ substr($driver->user->FULL_NAME ?? '-', 0, 1) }}
                            </div>
                            <span class="font-medium text-slate-700">{{ $driver->user->FULL_NAME ?? '-' }}</span>
                        </div>
                    </td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->user->EMAIL ?? '-' }}</td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->user->PHONE ?? '-' }}</td>
                    <td class="py-3 px-5">
                        @php
                            $st = strtoupper($driver->user->STATUS ?? '');
                            $badge = ['ACTIVE' => 'bg-green-100 text-green-700', 'SUSPENDED' => 'bg-amber-100 text-amber-700', 'BLOCKED' => 'bg-red-100 text-red-700'][$st] ?? 'bg-slate-100 text-slate-600';
                        @endphp
                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-semibold rounded-full {{ $badge }}">
                            {{ $driver->user->STATUS ?? '-' }}
                        </span>
                        @if (in_array($st, ['ACTIVE', 'SUSPENDED', 'BLOCKED'], true))
                            <button type="button" class="block mt-1 text-[11px] font-semibold text-blue-600 hover:underline"
                                    data-action="{{ route('admin.drivers.status', $driver->user->ID) }}"
                                    data-name="{{ $driver->user->FULL_NAME }}"
                                    data-status="{{ $st }}"
                                    data-reason="{{ $driver->user->STATUS_REASON }}"
                                    onclick="openStatusModal(this)">Change status</button>
                        @endif
                        @if (in_array($st, ['SUSPENDED', 'BLOCKED'], true) && $driver->user->STATUS_REASON)
                            <p class="text-[10px] text-slate-400 mt-1 max-w-[9rem] leading-tight">{{ \Illuminate\Support\Str::limit($driver->user->STATUS_REASON, 60) }}</p>
                        @endif
                    </td>
                    <td class="py-3 px-5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-semibold rounded-full
                            {{ strtoupper($driver->AVAILABILITY_STATUS ?? '') === 'ONLINE' ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">
                            <span class="w-1.5 h-1.5 rounded-full {{ strtoupper($driver->AVAILABILITY_STATUS ?? '') === 'ONLINE' ? 'bg-green-500' : 'bg-slate-400' }}"></span>
                            {{ $driver->AVAILABILITY_STATUS ?? '-' }}
                        </span>
                    </td>
                    <td class="py-3 px-5 whitespace-nowrap">
                        @if ($driver->RATING_COUNT)
                            <span class="text-amber-400">★</span>
                            <span class="font-semibold text-slate-700">{{ number_format($driver->AVG_RATING, 1) }}</span>
                            <span class="text-xs text-slate-400">({{ $driver->RATING_COUNT }})</span>
                        @else
                            <span class="text-slate-400 text-xs">No ratings yet</span>
                        @endif
                        @php $reportTotal = $reportCounts[$driver->ID] ?? 0; @endphp
                        @if ($reportTotal)
                            <span class="block text-[11px] font-semibold text-red-600 mt-0.5">{{ $reportTotal }} {{ $reportTotal == 1 ? 'report' : 'reports' }}</span>
                        @endif
                    </td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->VEHICLE_TYPE ?? '-' }}</td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->VEHICLE_PLATE ?? '-' }}</td>
                    <td class="py-3 px-5 text-slate-500">{{ $driver->SERVICE_CITY ?? '-' }}</td>
                    <td class="py-3 px-5">
                        @include('admin.partials.driver-documents', ['userId' => $driver->user->ID])
                    </td>
                </tr>
            @empty
                <tr><td colspan="10" class="py-8 text-center text-slate-400">No drivers found in database.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Change driver status popup --}}
<div id="status-modal" class="hidden fixed inset-0 z-50 bg-black/60 items-center justify-center p-4" onclick="if (event.target === this) closeStatusModal()">
    <form id="status-form" method="POST" action="" class="bg-white rounded-xl shadow-xl w-full max-w-md p-6">
        @csrf
        <h3 class="text-lg font-bold text-slate-800">Change driver status</h3>
        <p id="status-driver-name" class="text-sm text-slate-500 mt-0.5 mb-4"></p>

        <label class="block text-xs font-semibold text-slate-500 uppercase mb-1">Status</label>
        <select id="status-select" name="status" class="w-full border border-slate-200 rounded-lg px-3 py-2 bg-white text-sm" onchange="syncStatusHelp()">
            <option value="ACTIVE">Active - can log in and accept jobs</option>
            <option value="SUSPENDED">Suspended - temporarily cannot use the app</option>
            <option value="BLOCKED">Blocked - cannot use the app</option>
        </select>

        <label class="block text-xs font-semibold text-slate-500 uppercase mt-4 mb-1">Reason <span id="status-reason-note" class="normal-case font-normal text-slate-400">(shown to the driver)</span></label>
        <textarea id="status-reason" name="reason" rows="3" maxlength="500" placeholder="e.g. Several customer reports and low ratings"
                  class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm"></textarea>
        <p id="status-error" class="hidden text-xs text-red-600 mt-1">Please enter a reason. The driver will see it in the app.</p>

        <p class="text-xs text-slate-400 mt-3">The driver is set offline and sent an email and a notification. Jobs they already accepted are not changed.</p>

        <div class="flex justify-end gap-2 mt-5">
            <button type="button" onclick="closeStatusModal()" class="px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 rounded-lg">Cancel</button>
            <button type="submit" class="px-4 py-2 text-sm font-semibold text-white bg-[#4A5A7A] hover:bg-[#3C4A63] rounded-lg">Save status</button>
        </div>
    </form>
</div>

{{-- Document photo popup --}}
<div id="doc-preview" class="hidden fixed inset-0 z-50 bg-black/70 items-center justify-center p-4" onclick="if (event.target === this) closeDocPreview()">
    <div class="bg-white rounded-xl shadow-xl max-w-3xl w-full overflow-hidden">
        <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-100">
            <p id="doc-preview-label" class="font-semibold text-slate-700"></p>
            <div class="flex items-center gap-1">
                <a id="doc-preview-open" href="#" target="_blank" class="px-3 py-1.5 text-xs font-semibold text-blue-600 hover:bg-blue-50 rounded-lg">Open full size</a>
                <button type="button" onclick="closeDocPreview()" aria-label="Close" class="w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center text-xl leading-none">&times;</button>
            </div>
        </div>
        <div class="bg-slate-900 flex items-center justify-center">
            <img id="doc-preview-img" src="" alt="" class="max-h-[75vh] w-auto object-contain">
        </div>
    </div>
</div>

<script>
    function openStatusModal(btn) {
        const box = document.getElementById('status-modal');
        document.getElementById('status-form').action = btn.dataset.action;
        document.getElementById('status-driver-name').textContent = btn.dataset.name;
        document.getElementById('status-select').value = btn.dataset.status;
        document.getElementById('status-reason').value = btn.dataset.reason || '';
        document.getElementById('status-error').classList.add('hidden');
        syncStatusHelp();
        box.classList.remove('hidden');
        box.classList.add('flex');
    }

    function closeStatusModal() {
        const box = document.getElementById('status-modal');
        box.classList.add('hidden');
        box.classList.remove('flex');
    }

    function syncStatusHelp() {
        const active = document.getElementById('status-select').value === 'ACTIVE';
        document.getElementById('status-reason-note').textContent = active ? '(not needed)' : '(shown to the driver)';
    }

    document.getElementById('status-form').addEventListener('submit', function (e) {
        const needsReason = document.getElementById('status-select').value !== 'ACTIVE';
        if (needsReason && document.getElementById('status-reason').value.trim() === '') {
            e.preventDefault();
            document.getElementById('status-error').classList.remove('hidden');
        }
    });

    function openDocPreview(link) {
        const box = document.getElementById('doc-preview');
        document.getElementById('doc-preview-img').src = link.href;
        document.getElementById('doc-preview-img').alt = link.dataset.docLabel;
        document.getElementById('doc-preview-label').textContent = link.dataset.docLabel;
        document.getElementById('doc-preview-open').href = link.href;
        box.classList.remove('hidden');
        box.classList.add('flex');
    }

    function closeDocPreview() {
        const box = document.getElementById('doc-preview');
        box.classList.add('hidden');
        box.classList.remove('flex');
        document.getElementById('doc-preview-img').src = '';
    }

    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeDocPreview(); });
</script>
@endsection