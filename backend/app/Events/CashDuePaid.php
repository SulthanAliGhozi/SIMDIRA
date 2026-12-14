<?php

namespace App\Events;

use App\Models\CashDue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CashDuePaid
{
    use Dispatchable, SerializesModels;

    public function __construct(public CashDue $cashDue) {}
}
