<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $customer->exists ? __('Edit').' '.$customer->name : __('New Customer') }}</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8 space-y-4">
            <form method="POST" action="{{ $customer->exists ? route('customers.update', $customer) : route('customers.store') }}" class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6 space-y-4">
                @csrf
                @if ($customer->exists) @method('PUT') @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="phone" :value="__('Mobile *')" />
                        <x-text-input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="10" class="mt-1 block w-full" :value="old('phone', $customer->phone)" required autofocus />
                        <x-input-error :messages="$errors->get('phone')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="name" :value="__('Name *')" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $customer->name)" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="email" :value="__('Email')" />
                        <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $customer->email)" />
                        <x-input-error :messages="$errors->get('email')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="birthday" :value="__('Birthday')" />
                        <x-text-input id="birthday" name="birthday" type="date" class="mt-1 block w-full" :value="old('birthday', $customer->birthday?->toDateString())" />
                        <x-input-error :messages="$errors->get('birthday')" class="mt-1" />
                    </div>
                    <div>
                        <x-input-label for="anniversary" :value="__('Anniversary')" />
                        <x-text-input id="anniversary" name="anniversary" type="date" class="mt-1 block w-full" :value="old('anniversary', $customer->anniversary?->toDateString())" />
                        <x-input-error :messages="$errors->get('anniversary')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="address" :value="__('Address (for delivery)')" />
                        <textarea id="address" name="address" rows="2" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">{{ old('address', $customer->address) }}</textarea>
                        <x-input-error :messages="$errors->get('address')" class="mt-1" />
                    </div>
                    <div class="sm:col-span-2">
                        <x-input-label for="notes" :value="__('Notes / preferences')" />
                        <x-text-input id="notes" name="notes" class="mt-1 block w-full" :value="old('notes', $customer->notes)" placeholder="Jain food, likes window table..." />
                        <x-input-error :messages="$errors->get('notes')" class="mt-1" />
                    </div>
                </div>

                <div class="flex justify-end gap-2">
                    <a href="{{ $customer->exists ? route('customers.show', $customer) : route('customers.index') }}" class="px-4 py-2 text-sm rounded-md border text-gray-700">{{ __('Cancel') }}</a>
                    <x-primary-button>{{ __('Save') }}</x-primary-button>
                </div>
            </form>

            @if ($customer->exists)
                @can('delete', $customer)
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete {{ addslashes($customer->name) }}?')" class="text-right">
                        @csrf @method('DELETE')
                        <button class="text-sm text-red-600 underline">{{ __('Delete this customer') }}</button>
                    </form>
                @endcan
            @endif
        </div>
    </div>
</x-app-layout>
