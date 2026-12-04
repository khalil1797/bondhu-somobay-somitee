<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\ReceiptService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{
    public function __construct(
        private readonly ReceiptService $receiptService
    ) {}

    public function download(Payment $payment): Response
    {
        Gate::authorize('downloadReceipt', $payment);

        return $this->receiptService->downloadPdf($payment);
    }
}
