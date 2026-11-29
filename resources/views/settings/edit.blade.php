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

                {{-- Loyalty --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6" x-data="{ per: {{ (float) old('loyalty_points_per_100', $settings['loyalty_points_per_100']) }}, val: {{ (float) old('loyalty_point_value', $settings['loyalty_point_value']) }} }">
                    <h3 class="font-semibold text-gray-800 mb-4">{{ __('Customer loyalty points') }}</h3>
                    <label class="flex items-center gap-2 text-sm text-gray-700 mb-4">
                        <input type="hidden" name="loyalty_enabled" value="0">
                        <input type="checkbox" name="loyalty_enabled" value="1" class="rounded border-gray-300" @checked(old('loyalty_enabled', $settings['loyalty_enabled']))>
                        {{ __('Loyalty program on') }}
                    </label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="loyalty_points_per_100" :value="__('Points earned per ₹100 paid')" />
                            <x-text-input id="loyalty_points_per_100" name="loyalty_points_per_100" type="number" step="0.01" min="0" class="mt-1 block w-full" :value="old('loyalty_points_per_100', $settings['loyalty_points_per_100'])" x-model.number="per" required />
                            <x-input-error :messages="$errors->get('loyalty_points_per_100')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="loyalty_point_value" :value="__('Value of 1 point (₹)')" />
                            <x-text-input id="loyalty_point_value" name="loyalty_point_value" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('loyalty_point_value', $settings['loyalty_point_value'])" x-model.number="val" required />
                            <x-input-error :messages="$errors->get('loyalty_point_value')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="loyalty_min_redeem" :value="__('Minimum points to redeem')" />
                            <x-text-input id="loyalty_min_redeem" name="loyalty_min_redeem" type="number" min="0" class="mt-1 block w-full" :value="old('loyalty_min_redeem', $settings['loyalty_min_redeem'])" required />
                            <x-input-error :messages="$errors->get('loyalty_min_redeem')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="loyalty_max_redeem_percent" :value="__('Max % of bill payable by points')" />
                            <x-text-input id="loyalty_max_redeem_percent" name="loyalty_max_redeem_percent" type="number" step="0.01" min="0" max="100" class="mt-1 block w-full" :value="old('loyalty_max_redeem_percent', $settings['loyalty_max_redeem_percent'])" required />
                            <x-input-error :messages="$errors->get('loyalty_max_redeem_percent')" class="mt-1" />
                        </div>
                    </div>
                    <p class="mt-3 text-xs text-gray-500">{{ __('Customer gets back') }} <b x-text="(per * val).toFixed(2) + '%'"></b> {{ __('of the bill as points. Points are earned when a bill is fully paid and used as a discount before GST.') }}</p>
                </section>

                {{-- Reservations --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">{{ __('Table reservations') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="reservation_open_time" :value="__('First booking time')" />
                            <x-text-input id="reservation_open_time" name="reservation_open_time" type="time" class="mt-1 block w-full" :value="old('reservation_open_time', $settings['reservation_open_time'])" required />
                            <x-input-error :messages="$errors->get('reservation_open_time')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="reservation_close_time" :value="__('Last arrival time')" />
                            <x-text-input id="reservation_close_time" name="reservation_close_time" type="time" class="mt-1 block w-full" :value="old('reservation_close_time', $settings['reservation_close_time'])" required />
                            <x-input-error :messages="$errors->get('reservation_close_time')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="reservation_duration_minutes" :value="__('Default booking duration (min)')" />
                            <x-text-input id="reservation_duration_minutes" name="reservation_duration_minutes" type="number" class="mt-1 block w-full" :value="old('reservation_duration_minutes', $settings['reservation_duration_minutes'])" required />
                            <x-input-error :messages="$errors->get('reservation_duration_minutes')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="reservation_hold_minutes" :value="__('Show table "Reserved" before (min)')" />
                            <x-text-input id="reservation_hold_minutes" name="reservation_hold_minutes" type="number" class="mt-1 block w-full" :value="old('reservation_hold_minutes', $settings['reservation_hold_minutes'])" required />
                            <x-input-error :messages="$errors->get('reservation_hold_minutes')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="reservation_grace_minutes" :value="__('Mark late after (min)')" />
                            <x-text-input id="reservation_grace_minutes" name="reservation_grace_minutes" type="number" class="mt-1 block w-full" :value="old('reservation_grace_minutes', $settings['reservation_grace_minutes'])" required />
                            <x-input-error :messages="$errors->get('reservation_grace_minutes')" class="mt-1" />
                        </div>
                    </div>
                </section>

                {{-- WhatsApp --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6">
                    <h3 class="font-semibold text-gray-800 mb-1">{{ __('WhatsApp bill share') }}</h3>
                    <p class="text-xs text-gray-500 mb-4">{{ __('Bills open in WhatsApp (wa.me) with the bill text ready. No API key needed.') }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="whatsapp_country_code" :value="__('Country code')" />
                            <x-text-input id="whatsapp_country_code" name="whatsapp_country_code" inputmode="numeric" maxlength="3" class="mt-1 block w-full" :value="old('whatsapp_country_code', $settings['whatsapp_country_code'])" required />
                            <x-input-error :messages="$errors->get('whatsapp_country_code')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="whatsapp_link_days" :value="__('PDF link valid for (days, 0 = no link)')" />
                            <x-text-input id="whatsapp_link_days" name="whatsapp_link_days" type="number" min="0" max="90" class="mt-1 block w-full" :value="old('whatsapp_link_days', $settings['whatsapp_link_days'])" required />
                            <x-input-error :messages="$errors->get('whatsapp_link_days')" class="mt-1" />
                        </div>
                    </div>
                </section>

                {{-- Kitchen & dashboard --}}
                <section class="bg-white shadow-sm sm:rounded-lg p-4 sm:p-6">
                    <h3 class="font-semibold text-gray-800 mb-4">{{ __('Kitchen & dashboard') }}</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="kitchen_delay_minutes" :value="__('Flag KOT as delayed after (min)')" />
                            <x-text-input id="kitchen_delay_minutes" name="kitchen_delay_minutes" type="number" min="1" max="120" class="mt-1 block w-full" :value="old('kitchen_delay_minutes', $settings['kitchen_delay_minutes'])" required />
                            <x-input-error :messages="$errors->get('kitchen_delay_minutes')" class="mt-1" />
                        </div>
                        <div>
                            <x-input-label for="dashboard_refresh_seconds" :value="__('Dashboard auto refresh')" />
                            <select id="dashboard_refresh_seconds" name="dashboard_refresh_seconds" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                @foreach ([0 => __('Off'), 15 => '15 sec', 30 => '30 sec', 60 => '1 min', 120 => '2 min', 300 => '5 min'] as $sec => $text)
                                    <option value="{{ $sec }}" @selected((int) old('dashboard_refresh_seconds', $settings['dashboard_refresh_seconds']) === $sec)>{{ $text }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('dashboard_refresh_seconds')" class="mt-1" />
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
