<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Builds UPI "pay" deep links (NPCI format) and QR codes for them.
 * Any UPI app (GPay, PhonePe, Paytm, BHIM) can scan the QR with amount pre-filled.
 */
class UpiService
{
    public function __construct(protected SettingService $settings) {}

    public function isConfigured(): bool
    {
        return (bool) $this->settings->get('upi_id');
    }

    public function link(float $amount, string $note, ?string $reference = null): ?string
    {
        if (! $this->isConfigured()) {
            return null;
        }

        $params = array_filter([
            'pa' => $this->settings->get('upi_id'),
            'pn' => $this->settings->get('upi_payee_name') ?: $this->settings->get('restaurant_name'),
            'am' => number_format($amount, 2, '.', ''),
            'cu' => 'INR',
            'tn' => $note,
            'tr' => $reference ? preg_replace('/[^A-Za-z0-9]/', '', $reference) : null,
        ]);

        return 'upi://pay?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    /** Inline SVG markup of the QR code. */
    public function qrSvg(string $content): string
    {
        $options = new QROptions([
            'outputType' => 'svg',
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'addQuietzone' => true,
        ]);

        return (new QRCode($options))->render($content);
    }
}
