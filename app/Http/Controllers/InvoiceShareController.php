<?php

namespace App\Http\Controllers;

use App\Http\Requests\Invoice\ShareInvoiceRequest;
use App\Models\Invoice;
use App\Services\WhatsAppService;
use App\Support\AmountInWords;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class InvoiceShareController extends Controller
{
    public function __construct(protected WhatsAppService $whatsApp) {}

    /** Log the share and open WhatsApp click-to-chat with the bill text. */
    public function whatsapp(ShareInvoiceRequest $request, Invoice $invoice): RedirectResponse
    {
        $phone = $request->validated('phone');

        $invoice->forceFill([
            'whatsapp_shared_at' => now(),
            'whatsapp_shared_to' => $phone,
        ])->save();

        return redirect()->away($this->whatsApp->url($invoice, $phone));
    }

    /**
     * Bill PDF for the guest, opened from the WhatsApp message.
     * No login: protected by a signed URL that expires (setting whatsapp_link_days).
     */
    public function sharedPdf(Invoice $invoice): Response
    {
        abort_if($invoice->isVoid(), 404);

        $invoice->load(['items', 'order.restaurantTable', 'creator', 'validPayments']);

        return Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'seller' => $invoice->seller,
            'words' => AmountInWords::inr((float) $invoice->grand_total),
        ])->setPaper('a4')->stream($invoice->fileName());
    }
}
