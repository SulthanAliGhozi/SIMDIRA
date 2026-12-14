<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class MerchandiseOrder extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'order_code',
        'merchandise_product_id',
        'user_id',
        'buyer_name',
        'buyer_nim',
        'buyer_email',
        'buyer_phone',
        'size',
        'quantity',
        'total_amount',
        'payment_status',
        'payment_method',
        'proof_image',
        'midtrans_order_id',
        'midtrans_snap_token',
        'paid_at',
        'order_status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'total_amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->order_code)) {
                $order->order_code = 'STR-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['order_code', 'buyer_name', 'quantity', 'total_amount', 'payment_status', 'order_status'])
            ->logOnlyDirty()
            ->useLogName('dira_store');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(MerchandiseProduct::class, 'merchandise_product_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
