<?php

namespace App\Events;

use App\Models\OprecApplication;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OprecStatusUpdated
{
    use Dispatchable, SerializesModels;

    public function __construct(public OprecApplication $application, public ?string $initialPassword = null) {}
}
