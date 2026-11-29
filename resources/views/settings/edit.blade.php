<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Restaurant Settings') }}</h2>
    </x-slot>

    <div class="py-6 sm:py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif

            <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-6">
                @csrf
                @method('PUT')

                {{-- Basic info --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">{{ __('Restaurant profile') }}</h3>

                    <div class="flex flex-col sm:flex-row sm:items-center gap-4 mb-6" x-data="{ preview: @js(setting()->logoUrl()) }">
                        <div class="h-20 w-20 rounded-lg border bg-gray-50 flex items-center justify-center overflow-hidden">
                            <template x-if="preview"><img :src="preview" alt="Logo" class="h-full w-full object-contain"></template>
                            <template x-if="!preview"><span class="text-xs text-gray-400">{{ __('No logo') }}</span></template>
                        </div>
                        <div class="space-y-2">
                            <x-input-label for="logo" :value="__('Logo (JPG/PNG/WEBP, max 1 MB)')" />
                            <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                                   @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
                                   class="block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
                            @if (setting('logo_path'))
                                <label class="inline-flex items-center gap-2 text-sm text-gray-600">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300"> {{ __('Remove current logo') }}
                                </label>
                            @endif
                            <x-input-error :messages="$errors->get('logo')" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ([
                            ['restaurant_name', 'Restaurant name *', 'text'],
                            ['tagline', 'Tagline', 'text'],
                            ['phone', 'Phone', 'tel'],
                            ['email', 'Email', 'email'],
                        ] as [$field, $label, $type])
                            <div>
                                <x-input-label :for="$field" :value="__($label)" />
                                <x-text-input :id="$field" :name="$field" :type="$type" class="mt-1 block w-full" :value="old($field, $settings[$field])" />
                                <x-input-error :messages="$errors->get($field)" class="mt-1" />
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Address --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">{{ __('Address') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="sm:col-span-3">
                            <x-input-label for="address" :value="__('Address')" />
                            <textarea id="address" name="address" rows="2" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('address', $settings['address']) }}</textarea>
                            <x-input-error :messages="$errors->get('address')" class="mt-1" />
                        </div>
                        @foreach ([['city', 'City'], ['state', 'State'], ['pincode', 'Pincode']] as [$field, $label])
                            <div>
                                <x-input-label :for="$field" :value="__($label)" />
                                <x-text-input :id="$field" :name="$field" type="text" class="mt-1 block w-full" :value="old($field, $settings[$field])" />
                                <x-input-error :messages="$errors->get($field)" class="mt-1" />
                            </div>
                        @endforeach
                    </div>
                </section>

                {{-- Tax & billing --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6" x-data="{ gst: {{ (float) old('gst_rate', $settings['gst_rate']) }} }">
                    <h3 class="font-semibold text-gray-800 mb-4">{{ __('Tax & billing') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="gstin" :value="__('GSTIN')" />
                            <x-text-input id="gstin" name="gstin" type="text" maxlength="15" class="mt-1 block w-full uppercase" :value="old('gstin', $settings['gstin'])" placeholder="27ABCDE1234F1Z5" />
                            <x-input-error :messages="$errors->get('gstin')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="fssai_number" :value="__('FSSAI licence no.')" />
                            <x-text-input id="fssai_number" name="fssai_number" type="text" maxlength="14" class="mt-1 block w-full" :value="old('fssai_number', $settings['fssai_number'])" />
                            <x-input-error :messages="$errors->get('fssai_number')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="gst_rate" :value="__('GST rate % *')" />
                            <x-text-input id="gst_rate" name="gst_rate" type="number" step="0.01" min="0" max="28" class="mt-1 block w-full" x-model.number="gst" />
                            <p class="mt-1 text-xs text-gray-500">
                                CGST <span x-text="(gst / 2).toFixed(2)"></span>% + SGST <span x-text="(gst / 2).toFixed(2)"></span>%
                            </p>
                            <x-input-error :messages="$errors->get('gst_rate')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="service_charge_rate" :value="__('Service charge % *')" />
                            <x-text-input id="service_charge_rate" name="service_charge_rate" type="number" step="0.01" min="0" max="20" class="mt-1 block w-full" :value="old('service_charge_rate', $settings['service_charge_rate'])" />
                            <x-input-error :messages="$errors->get('service_charge_rate')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="currency_symbol" :value="__('Currency symbol *')" />
                            <x-text-input id="currency_symbol" name="currency_symbol" type="text" maxlength="5" class="mt-1 block w-full" :value="old('currency_symbol', $settings['currency_symbol'])" />
                            <x-input-error :messages="$errors->get('currency_symbol')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="invoice_prefix" :value="__('Invoice prefix *')" />
                            <x-text-input id="invoice_prefix" name="invoice_prefix" type="text" maxlength="5" class="mt-1 block w-full" :value="old('invoice_prefix', $settings['invoice_prefix'])" />
                            <x-input-error :messages="$errors->get('invoice_prefix')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="upi_id" :value="__('UPI ID (for payment QR)')" />
                            <x-text-input id="upi_id" name="upi_id" type="text" class="mt-1 block w-full" :value="old('upi_id', $settings['upi_id'])" placeholder="spicegarden@okicici" />
                            <x-input-error :messages="$errors->get('upi_id')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="upi_payee_name" :value="__('UPI payee name')" />
                            <x-text-input id="upi_payee_name" name="upi_payee_name" type="text" maxlength="50" class="mt-1 block w-full" :value="old('upi_payee_name', $settings['upi_payee_name'])" />
                            <x-input-error :messages="$errors->get('upi_payee_name')" class="mt-1" />
                        </div>
                        <div class="sm:col-span-2">
                            <x-input-label for="invoice_footer" :value="__('Invoice footer note')" />
                            <x-text-input id="invoice_footer" name="invoice_footer" type="text" class="mt-1 block w-full" :value="old('invoice_footer', $settings['invoice_footer'])" />
                            <x-input-error :messages="$errors->get('invoice_footer')" class="mt-1" />
                        </div>
                    </div>
                </section>

                <div class="flex justify-end">
                    <x-primary-button class="w-full sm:w-auto justify-center">{{ __('Save settings') }}</x-primary-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
