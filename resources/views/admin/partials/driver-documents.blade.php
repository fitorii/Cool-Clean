{{-- One tile per document type: the photo when we have it, otherwise "Missing" with an Upload button. --}}
<div class="flex gap-2">
    @foreach ($docLabels as $type => $label)
        @php $doc = $documents[$userId][$type] ?? null; @endphp
        <div class="w-20 text-center">
            @if ($doc && $doc->AVAILABLE)
                <a href="{{ route('admin.drivers.document', $doc->ID) }}" target="_blank" title="{{ $label }}"
                   data-doc-label="{{ $label }}" onclick="openDocPreview(this); return false;">
                    <img src="{{ route('admin.drivers.document', $doc->ID) }}" class="h-14 w-20 object-cover rounded border border-slate-200 hover:ring-2 hover:ring-blue-400" alt="{{ $label }}">
                </a>
            @else
                <div class="h-14 w-20 rounded border border-dashed border-amber-300 bg-amber-50 flex items-center justify-center text-[10px] font-semibold text-amber-700">Missing</div>
            @endif
            <span class="block text-[10px] text-slate-500 leading-tight mt-0.5">{{ $label }}</span>
            <form method="POST" action="{{ route('admin.drivers.document.upload', [$userId, $type]) }}" enctype="multipart/form-data">
                @csrf
                <label class="cursor-pointer text-[10px] font-semibold text-blue-600 hover:underline">
                    {{ $doc && $doc->AVAILABLE ? 'Replace' : 'Upload' }}
                    <input type="file" name="document" accept="image/*" class="hidden" onchange="this.form.submit()">
                </label>
            </form>
        </div>
    @endforeach
</div>
