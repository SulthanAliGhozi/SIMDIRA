<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EventRegistration extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'registration_code',
        'name',
        'nim',
        'email',
        'phone',
        'amount_paid',
        'payment_status',
        'payment_expires_at',
        'midtrans_order_id',
        'midtrans_snap_token',
        'is_attended',
        'attended_at',
        'certificate_code',
    ];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'integer',
            'payment_expires_at' => 'datetime',
            'is_attended' => 'boolean',
            'attended_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (EventRegistration $registration) {
            if (empty($registration->registration_code)) {
                $registration->registration_code = 'EVT-' . now()->format('Y') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
