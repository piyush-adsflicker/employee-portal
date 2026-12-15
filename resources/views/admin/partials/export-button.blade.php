@php
    $exportUrl = request()->fullUrlWithQuery(['export' => 'csv', 'page' => null]);
    $btnLabel = $label ?? 'Export CSV';
@endphp

<a href="{{ $exportUrl }}"
    class="px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl font-bold text-xs shadow-sm transition-colors inline-flex items-center gap-1.5 whitespace-nowrap">
    <i class="fa-solid fa-file-excel"></i>
    <span>{{ $btnLabel }}</span>
</a>