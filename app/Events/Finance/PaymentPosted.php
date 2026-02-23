<?php

namespace App\Events\Finance;

use App\Models\Paiement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PaymentPosted
{
    use Dispatchable, SerializesModels;

    public function __construct(public Paiement $payment)
    {
    }
}

