<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Transaction extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'event_id',
        'created_by',
        'type',
        'category',
        'amount',
        'transaction_date',
        'description',
        'receipt_image',
        'reference_type',
        'reference_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'transaction_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Transaction $transaction) {
            if (empty($transaction->cabinet_id)) {
                $transaction->cabinet_id = Cabinet::active()?->id;
            }
            if (empty($transaction->created_by) && auth()->check()) {
                $transaction->created_by = auth()->id();
            }
            if (empty($transaction->transaction_date)) {
                $transaction->transaction_date = now()->toDateString();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'category', 'amount', 'transaction_date', 'description', 'event_id'])
            ->logOnlyDirty()
            ->useLogName('keuangan');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function currentBalance(?int $cabinetId = null): int
    {
        $cabinetId ??= Cabinet::active()?->id;
        if (! $cabinetId) {
            return 0;
        }

        $income = (int) static::where('cabinet_id', $cabinetId)->where('type', 'income')->sum('amount');
        $expense = (int) static::where('cabinet_id', $cabinetId)->where('type', 'expense')->sum('amount');

        return $income - $expense;
    }
}
