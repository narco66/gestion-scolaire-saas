<?php

namespace App\Listeners\Finance;

use App\Events\Finance\PaymentPosted;
use App\Services\Finance\ReceiptService;

class GenerateReceiptForPayment
{
    public function __construct(private readonly ReceiptService $receiptService)
    {
    }

    public function handle(PaymentPosted $event): void
    {
        $this->receiptService->generateForPayment($event->payment);
    }
}

