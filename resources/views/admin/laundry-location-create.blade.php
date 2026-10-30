@extends('layouts.admin')

@section('title', 'Add Laundry Location - CoolClean')

@section('content')
<style>
    .lc-title    { font-size: 1.875rem; font-weight: 700; color: #1e293b; margin: 0; }
    .lc-subtitle { color: #64748b; margin: 4px 0 24px; }
    .lc-card  { background: #fff; border-radius: 12px; padding: 28px 30px; max-width: 560px;
                box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .lc-group { margin-bottom: 20px; }
    .lc-label { display: block; font-weight: 600; color: #334155; margin-bottom: 8px; }
    .lc-input { width: 100%; box-sizing: border-box; padding: 12px 14px; border: 1px solid #cbd5e1;
                border-radius: 8px; font: inherit; color: #1e293b; background: #fff; }
    .lc-input:focus { outline: none; border-color: #0f172a; box-shadow: 0 0 0 3px rgba(15,23,42,.1); }
    .lc-error { color: #dc2626; font-size: .85rem; margin-top: 6px; }
    .lc-actions { display: flex; gap: 12px; margin-top: 8px; }
    .lc-btn   { flex: 1; padding: 14px; background: #0f172a; color: #fff; font: inherit; font-weight: 600;
                border: none; border-radius: 8px; cursor: pointer; }
    .lc-btn:hover { background: #1e293b; }
    .lc-cancel { flex: 1; padding: 14px; text-align: center; border: 1px solid #cbd5e1; border-radius: 8px;
                 color: #334155; font-weight: 600; text-decoration: none; background: #fff; }
    .lc-cancel:hover { background: #f8fafc; }
</style>

<h1 class="lc-title">Add Laundry Location</h1>
<p class="lc-subtitle">Add a new self-service laundry location for drivers.</p>

<div class="lc-card">
    <form method="POST" action="{{ route('admin.laundry-locations.store') }}">
        @csrf

        <div class="lc-group">
            <label class="lc-label" for="name">Name</label>
            <input class="lc-input" type="text" id="name" name="name" value="{{ old('name') }}" required>
            @error('name') <div class="lc-error">{{ $message }}</div> @enderror
        </div>

        <div class="lc-group">
            <label class="lc-label" for="address">Address</label>
            <textarea class="lc-input" id="address" name="address" rows="3" required>{{ old('address') }}</textarea>
            @error('address') <div class="lc-error">{{ $message }}</div> @enderror
        </div>

        <div class="lc-group">
            <label class="lc-label" for="status">Status</label>
            <select class="lc-input" id="status" name="status">
                <option value="ACTIVE" {{ old('status', 'ACTIVE') === 'ACTIVE' ? 'selected' : '' }}>Active</option>
                <option value="INACTIVE" {{ old('status') === 'INACTIVE' ? 'selected' : '' }}>Inactive</option>
            </select>
            @error('status') <div class="lc-error">{{ $message }}</div> @enderror
        </div>

        <div class="lc-actions">
            <a href="{{ route('admin.laundry-locations') }}" class="lc-cancel">Cancel</a>
            <button type="submit" class="lc-btn">Save Location</button>
        </div>
    </form>
</div>
@endsection