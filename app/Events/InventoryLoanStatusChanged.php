<?php

namespace App\Events;

use App\Models\InventoryLoan;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InventoryLoanStatusChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(public InventoryLoan $loan) {}
}
