<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Inventory extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'code',
        'name',
        'category',
        'total_stock',
        'available_stock',
        'condition',
        'image',
        'description',
        'is_borrowable',
    ];

    protected function casts(): array
    {
        return [
            'total_stock' => 'integer',
            'available_stock' => 'integer',
            'is_borrowable' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Inventory $inventory) {
            if (empty($inventory->code)) {
                $next = (static::max('id') ?? 0) + 1;
                $inventory->code = sprintf('BRG-%03d', $next);
            }
            if ($inventory->available_stock === null) {
                $inventory->available_stock = $inventory->total_stock;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['code', 'name', 'total_stock', 'available_stock', 'condition', 'is_borrowable'])
            ->logOnlyDirty()
            ->useLogName('inventaris');
    }

    public function loans(): HasMany
    {
        return $this->hasMany(InventoryLoan::class);
    }
}
