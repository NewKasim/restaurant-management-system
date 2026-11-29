<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $table->exists ? __('Edit Table').' '.$table->number : __('New Table') }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <x-flash />

            <form method="POST" action="{{ $table->exists ? route('tables.update', $table) : route('tables.store') }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($table->exists) @method('PUT') @endif

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="number" :value="__('Table number *')" />
                        <x-text-input id="number" name="number" class="mt-1 block w-full uppercase" :value="old('number', $table->number)" placeholder="T1" required autofocus />
                        <x-input-error :messages="$errors->get('number')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="capacity" :value="__('Seats *')" />
                        <x-text-input id="capacity" name="capacity" type="number" min="1" max="50" class="mt-1 block w-full" :value="old('capacity', $table->capacity)" required />
                        <x-input-error :messages="$errors->get('capacity')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="area" :value="__('Area / section')" />
                        <x-text-input id="area" name="area" list="area-list" class="mt-1 block w-full" :value="old('area', $table->area)" placeholder="AC Hall" />
                        <datalist id="area-list">
                            @foreach ($areas as $area)
                                <option value="{{ $area }}">
                            @endforeach
                        </datalist>
                        <x-input-error :messages="$errors->get('area')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="sort_order" :value="__('Display order')" />
                        <x-text-input id="sort_order" name="sort_order" type="number" min="0" class="mt-1 block w-full" :value="old('sort_order', $table->sort_order ?? 0)" />
                        <x-input-error :messages="$errors->get('sort_order')" class="mt-1" />
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm text-gray-700">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300" @checked(old('is_active', $table->is_active))>
                    {{ __('Active (show on floor for waiters)') }}
                </label>

                <div class="flex justify-end gap-2">
                    <a href="{{ route('tables.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>

            @if ($table->exists)
                @can('configure tables')
                    <form method="POST" action="{{ route('tables.destroy', $table) }}" onsubmit="return confirm('Delete table {{ $table->number }}?')" class="text-right">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 underline">{{ __('Delete this table') }}</button>
                        @unless ($table->isFree())
                            <p class="text-xs text-gray-500">{{ __('Only a free table can be deleted.') }}</p>
                        @endunless
                    </form>
                @endcan
            @endif
        </div>
    </div>
</x-app-layout>
