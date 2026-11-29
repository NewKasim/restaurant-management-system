{{-- Kitchen board columns. Expects $columns: status => Collection<Kot>. --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    @foreach ($columns as $statusValue => $tickets)
        @php $status = App\Enums\KotStatus::from($statusValue); @endphp
        <section>
            <h3 class="mb-2 flex items-center justify-between text-sm font-semibold uppercase tracking-wide text-gray-600">
                <span>{{ $status->label() }}</span>
                <span class="px-2 py-0.5 rounded-full text-white text-xs {{ $status->headerClasses() }}">{{ $tickets->count() }}</span>
            </h3>
            <div class="space-y-3">
                @forelse ($tickets as $kot)
                    @include('kitchen._ticket', ['kot' => $kot])
                @empty
                    <p class="p-4 text-center text-sm text-gray-400 border-2 border-dashed rounded-lg">{{ __('Nothing here') }}</p>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
