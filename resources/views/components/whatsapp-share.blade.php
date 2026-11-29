@props(['invoice', 'compact' => false])
{{--
    Share the bill on WhatsApp (wa.me click-to-chat). Phone is pre-filled
    from the bill/customer; empty phone lets staff pick the chat in WhatsApp.
--}}
@can('share', $invoice)
    <form method="GET" action="{{ route('invoices.whatsapp', $invoice) }}" target="_blank"
          {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2']) }}>
        <input type="tel" name="phone" inputmode="numeric" maxlength="14" pattern="[0-9 +\-]{10,14}"
               value="{{ old('phone', $invoice->customer_phone ?: $invoice->whatsapp_shared_to) }}" placeholder="{{ __('Mobile no.') }}"
               aria-label="{{ __('WhatsApp number') }}"
               @class(['border-gray-300 rounded-md shadow-sm text-sm', 'w-32 py-1' => $compact, 'w-40' => ! $compact])>
        <button @class(['inline-flex items-center gap-1 rounded-md bg-[#25D366] text-white font-semibold hover:bg-[#1ebe5b]', 'px-2 py-1 text-xs' => $compact, 'px-3 py-2 text-sm' => ! $compact])>
            <svg viewBox="0 0 24 24" class="h-4 w-4 fill-current" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2Zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.2.1-.1 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.1-.3-.2-.5-.3Z"/></svg>
            {{ __('WhatsApp') }}
        </button>
        @if ($invoice->whatsapp_shared_at)
            <span class="text-xs text-gray-500">{{ __('Sent') }} {{ $invoice->whatsapp_shared_at->format('d M, h:i A') }}@if ($invoice->whatsapp_shared_to) · {{ $invoice->whatsapp_shared_to }}@endif</span>
        @endif
        <x-input-error :messages="$errors->get('phone')" class="w-full" />
    </form>
@endcan
