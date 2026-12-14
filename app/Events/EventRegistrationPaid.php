<?php

namespace App\Events;

use App\Models\EventRegistration;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EventRegistrationPaid
{
    use Dispatchable, SerializesModels;

    public function __construct(public EventRegistration $registration) {}
}
