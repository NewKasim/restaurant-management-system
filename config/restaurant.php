<?php

/*
| Default restaurant settings. These are only fallbacks: the real values
| live in the `settings` table and are edited from Settings screen.
*/

return [
    'defaults' => [
        'restaurant_name' => env('APP_NAME', 'My Restaurant'),
        'tagline' => null,
        'logo_path' => null,
        'phone' => null,
        'email' => null,
        'address' => null,
        'city' => null,
        'state' => null,
        'pincode' => null,
        'gstin' => null,
        'fssai_number' => null,
        'gst_rate' => '5',            // total GST %, split equally into CGST + SGST
        'service_charge_rate' => '0', // optional service charge %
        'currency_symbol' => '₹',
        'invoice_prefix' => 'INV',
        'invoice_footer' => 'Thank you! Visit again.',
        'upi_id' => null,             // restaurant UPI VPA, e.g. spicegarden@okicici (for QR)
        'upi_payee_name' => null,     // name shown in UPI app (defaults to restaurant name)
        'loyalty_enabled' => '1',
        'loyalty_points_per_100' => '5',      // points earned per ₹100 of paid bill
        'loyalty_point_value' => '1',         // ₹ value of 1 point when redeemed
        'loyalty_min_redeem' => '50',         // minimum points to redeem at once
        'loyalty_max_redeem_percent' => '50', // max % of bill (after discount) payable by points
        'reservation_duration_minutes' => '90', // default time a booked table is blocked
        'reservation_hold_minutes' => '60',     // table shows "Reserved" this long before arrival
        'reservation_grace_minutes' => '20',    // after this, a not-arrived booking is shown as late
        'reservation_open_time' => '11:00',     // bookings accepted from (first slot)
        'reservation_close_time' => '23:00',    // last arrival time
        'kitchen_delay_minutes' => '15',        // KOT older than this is flagged as delayed
        'dashboard_refresh_seconds' => '30',    // dashboard auto refresh (0 = off)
        'whatsapp_country_code' => '91',        // added before 10 digit mobile numbers for wa.me
        'whatsapp_link_days' => '7',            // bill PDF link in WhatsApp works this many days (0 = no link)
    ],
];
