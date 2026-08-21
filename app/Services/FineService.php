<?php

namespace App\Services;

use App\Models\Loan;
use Carbon\CarbonInterface;

class FineService
{
    public function amount(Loan $loan, ?CarbonInterface $on = null): int
    {
        // Deferred: tarif, grace period, pembulatan, dan pembayaran belum disahkan di PRD.
        return 0;
    }

    public function refresh(Loan $loan, ?CarbonInterface $on = null): Loan
    {
        $amount = $this->amount($loan, $on);
        if ((float) $loan->denda !== $amount) {
            $loan->forceFill(['denda' => $amount])->saveQuietly();
        }

        return $loan;
    }
}
