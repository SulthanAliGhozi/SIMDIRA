<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class CashDue extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'user_id',
        'month',
        'year',
        'amount',
        'status',
        'payment_method',
        'proof_image',
        'midtrans_order_id',
        'midtrans_snap_token',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'month' => 'integer',
            'year' => 'integer',
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CashDue $due) {
            if (empty($due->cabinet_id)) {
                $due->cabinet_id = Cabinet::active()?->id;
            }
        });

        static::updating(function (CashDue $due) {
            // Jika nominal iuran kas berubah sebelum lunas, reset token Midtrans lama agar nominal pembayaran tidak mismatch
            if ($due->isDirty('amount') && $due->status !== 'paid') {
                $due->midtrans_order_id = null;
                $due->midtrans_snap_token = null;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['user_id', 'month', 'year', 'amount', 'status', 'payment_method'])
            ->logOnlyDirty()
            ->useLogName('iuran_kas');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getPeriodLabelAttribute(): string
    {
        $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        return ($months[$this->month] ?? $this->month) . ' ' . $this->year;
    }
}
