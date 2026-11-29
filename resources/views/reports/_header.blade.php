{{-- Report tabs + date range picker + CSV export. Expects $preset, $from, $to (except monthly). --}}
<div class="flex flex-wrap gap-2 text-sm">
    @foreach (['reports.sales' => 'Sales', 'reports.monthly' => 'Monthly', 'reports.items' => 'Items', 'reports.payments' => 'Payments', 'reports.gst' => 'GST'] as $route => $label)
        <a href="{{ route($route, request()->routeIs('reports.monthly') ? [] : array_filter(['preset' => $preset ?? null, 'from' => isset($from) ? $from->toDateString() : null, 'to' => isset($to) ? $to->toDateString() : null])) }}"
           @class(['px-3 py-1.5 rounded-md', 'bg-indigo-600 text-white' => request()->routeIs($route), 'bg-white text-gray-700 border' => ! request()->routeIs($route)])>{{ __($label) }}</a>
    @endforeach
</div>

@isset($preset)
    <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-3 flex flex-wrap items-center gap-2" x-data="{ preset: @js($preset) }">
        @foreach (request()->except(['preset', 'from', 'to', 'export', 'page']) as $k => $v)
            <input type="hidden" name="{{ $k }}" value="{{ $v }}">
        @endforeach
        <div class="flex flex-wrap gap-1">
            @foreach (App\Services\ReportService::PRESETS as $key => $label)
                <label class="cursor-pointer">
                    <input type="radio" name="preset" value="{{ $key }}" x-model="preset" class="sr-only peer" @if ($key !== 'custom') onchange="this.form.submit()" @endif>
                    <span class="inline-block px-2.5 py-1 rounded-md border text-xs peer-checked:bg-gray-800 peer-checked:text-white peer-checked:border-gray-800">{{ __($label) }}</span>
                </label>
            @endforeach
        </div>
        <div class="flex items-center gap-2" x-show="preset === 'custom'" x-cloak>
            <input type="date" name="from" value="{{ $from->toDateString() }}" max="{{ today()->toDateString() }}" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="{{ __('From') }}">
            <span class="text-gray-500">–</span>
            <input type="date" name="to" value="{{ $to->toDateString() }}" max="{{ today()->toDateString() }}" class="border-gray-300 rounded-md shadow-sm text-sm" aria-label="{{ __('To') }}">
            <x-primary-button>{{ __('Show') }}</x-primary-button>
        </div>
        <span class="text-sm text-gray-600 ms-auto">
            {{ $from->format('d M Y') }}@unless ($from->isSameDay($to)) – {{ $to->format('d M Y') }}@endunless
        </span>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="px-3 py-1.5 rounded-md border text-sm text-gray-700 bg-white">⬇ CSV</a>
    </form>
@endisset
