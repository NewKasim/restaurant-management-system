<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Kitchen') }}</h2>
            <span class="text-xs text-gray-500" x-data x-text="'Auto refresh · ' + ($store.kitchen?.updated || '')"></span>
        </div>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <x-flash />
            @if ($errors->any())
                <div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-800">{{ $errors->first() }}</div>
            @endif

            {{-- Board is re-fetched every 10 seconds so new KOTs appear without reload. --}}
            <div x-data="kitchenBoard(@js(route('kitchen.board')))" x-init="start()" x-ref="board">
                @include('kitchen._board')
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.store('kitchen', { updated: new Date().toLocaleTimeString() });
            });

            function kitchenBoard(url) {
                return {
                    start() {
                        setInterval(() => this.refresh(), 10000);
                    },
                    async refresh() {
                        try {
                            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                            if (!res.ok) return;
                            this.$refs.board.innerHTML = await res.text();
                            Alpine.store('kitchen').updated = new Date().toLocaleTimeString();
                        } catch (e) { /* offline: keep current board */ }
                    },
                };
            }
        </script>
    @endpush
</x-app-layout>
