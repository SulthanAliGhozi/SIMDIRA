<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class OprecBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'cabinet_id',
        'title',
        'slug',
        'oprec_type',
        'pic_division_id',
        'pic_user_id',
        'event_id',
        'audience',
        'committee_divisions',
        'description',
        'requirements',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
            'committee_divisions' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OprecBatch $batch) {
            if (empty($batch->slug)) {
                $batch->slug = Str::slug($batch->title) . '-' . Str::lower(Str::random(4));
            }
            if (empty($batch->cabinet_id)) {
                $batch->cabinet_id = Cabinet::active()?->id;
            }
        });
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function picDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'pic_division_id');
    }

    public function picUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(OprecApplication::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->is_active && now()->between($this->start_date->startOfDay(), $this->end_date->endOfDay());
    }
}
