@if ($records->hasPages())
    <div class="flex justify-between px-4 sm:px-6 py-4 text-sm font-semibold text-indigo-600">
        <span>@if ($records->previousPageUrl())<a href="{{ $records->previousPageUrl() }}">Lebih baru</a>@endif</span>
        <span>@if ($records->nextPageUrl())<a href="{{ $records->nextPageUrl() }}">Lebih lama</a>@endif</span>
    </div>
@endif
