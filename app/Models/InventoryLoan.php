<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class InventoryLoan extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'loan_code',
        'inventory_id',
        'borrower_name',
        'organization',
        'email',
        'phone',
        'quantity',
        'loan_date',
        'expected_return_date',
        'actual_return_date',
        'purpose',
        'status',
        'return_condition',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'loan_date' => 'date',
            'expected_return_date' => 'date',
            'actual_return_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (InventoryLoan $loan) {
            if (empty($loan->loan_code)) {
                $loan->loan_code = 'INV-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
            }
        });

        static::deleting(function (InventoryLoan $loan) {
            if ($loan->status === 'borrowed') {
                DB::transaction(function () use ($loan) {
                    $inv = Inventory::whereKey($loan->inventory_id)->lockForUpdate()->first();
                    if ($inv) {
                        $inv->update([
                            'available_stock' => min($inv->total_stock, $inv->available_stock + $loan->quantity),
                        ]);
                    }
                });
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['loan_code', 'inventory_id', 'borrower_name', 'quantity', 'status', 'return_condition'])
            ->logOnlyDirty()
            ->useLogName('peminjaman_inventaris');
    }

    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status === 'borrowed'
            && $this->expected_return_date
            && $this->expected_return_date->lt(today());
    }
}
