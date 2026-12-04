<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Setting;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class ReceiptService
{
    public function downloadPdf(Payment $payment): Response
    {
        if (! $payment->isPaid()) {
            abort(404, 'Receipt is only available for verified/paid payments.');
        }

        $payment->loadMissing(['member', 'monthlyDue', 'paymentMethod', 'verifiedBy']);

        $samity = [
            'name' => Setting::getValue('samity_name', config('samity.name')),
            'tagline' => Setting::getValue('samity_tagline', ''),
            'phone' => Setting::getValue('samity_phone', ''),
            'email' => Setting::getValue('samity_email', ''),
            'address' => Setting::getValue('samity_address', ''),
        ];

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'samity' => $samity,
        ])->setPaper('a4', 'portrait');

        $filename = ($payment->receipt_number ?: $payment->payment_number).'.pdf';

        return $pdf->download($filename);
    }
}
