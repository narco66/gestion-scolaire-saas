<?php

namespace App\Listeners\Finance;

use App\Events\Finance\PaymentPosted;
use App\Services\Finance\LedgerService;

class WriteLedgerEntriesForPayment
{
    public function __construct(private readonly LedgerService $ledgerService)
    {
    }

    public function handle(PaymentPosted $event): void
    {
        $this->ledgerService->recordPayment($event->payment);
    }
}

