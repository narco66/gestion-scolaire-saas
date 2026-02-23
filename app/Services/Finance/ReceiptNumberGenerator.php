<?php

namespace App\Services\Finance;

use App\Models\Receipt;

class ReceiptNumberGenerator
{
    public function next(int $tenantId, int $year): array
    {
        $lastSequence = Receipt::query()
            ->where('tenant_id', $tenantId)
            ->where('fiscal_year', $year)
            ->lockForUpdate()
            ->max('sequence');

        $sequence = ((int) $lastSequence) + 1;

        return [
            'sequence' => $sequence,
            'receipt_number' => sprintf('REC-%d-%06d', $year, $sequence),
        ];
    }
}

