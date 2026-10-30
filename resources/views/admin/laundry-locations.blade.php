@extends('layouts.admin')

@section('title', 'Laundry Locations - CoolClean')

@section('content')
<style>
    .ll-title    { font-size: 1.875rem; font-weight: 700; color: #1e293b; margin: 0; }
    .ll-subtitle { color: #64748b; margin: 4px 0 24px; }
    .ll-alert    { background: #dcfce7; color: #166534; border-radius: 10px; padding: 12px 16px; margin-bottom: 20px; }
    .ll-wrap  { background: #fff; border-radius: 12px; overflow-x: auto; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .ll-table { width: 100%; border-collapse: collapse; text-align: left; white-space: nowrap; }
    .ll-table th { color: #94a3b8; font-size: .75rem; font-weight: 600; text-transform: uppercase;
                   padding: 16px 24px; background: #f8fafc; border-bottom: 1px solid #f1f5f9; }
    .ll-table td { padding: 18px 24px; border-bottom: 1px solid #f1f5f9; color: #64748b; }
    .ll-table tr:last-child td { border-bottom: none; }
    .ll-table td.ll-name { color: #334155; font-weight: 600; }
    .ll-badge { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px;
                font-size: .8rem; font-weight: 600; }
    .ll-badge::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: currentColor; }
    .ll-active   { background: #dcfce7; color: #15803d; }
    .ll-inactive { background: #f1f5f9; color: #64748b; }
    .ll-btn { display: inline-block; margin-top: 20px; padding: 10px 28px; background: #0f172a; color: #fff;
              font-weight: 600; border-radius: 8px; text-decoration: none; }
    .ll-btn:hover { background: #1e293b; }
</style>

<h1 class="ll-title">Laundry Locations</h1>
<p class="ll-subtitle">View self-service laundry locations used by drivers.</p>

@if (session('success'))
    <div class="ll-alert">{{ session('success') }}</div>
@endif

<div class="ll-wrap">
    <table class="ll-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Address</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($locations as $location)
                <tr>
                    <td class="ll-name">{{ $location->NAME }}</td>
                    <td>{{ $location->ADDRESS }}</td>
                    <td>
                        <span class="ll-badge {{ $location->STATUS === 'ACTIVE' ? 'll-active' : 'll-inactive' }}">
                            {{ $location->STATUS }}
                        </span>
                    </td>
                </tr>
            @empty
                <tr><td colspan="3" style="text-align:center; color:#94a3b8;">No laundry locations yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<a href="{{ route('admin.laundry-locations.create') }}" class="ll-btn">+ Add</a>
@endsection