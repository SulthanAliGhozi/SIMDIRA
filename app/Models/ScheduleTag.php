<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ScheduleTag extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'color',
        'is_full_day_lock',
        'is_blackout',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_full_day_lock' => 'boolean',
            'is_blackout' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ScheduleTag $tag) {
            if (empty($tag->slug)) {
                $tag->slug = Str::slug($tag->name);
            }
        });
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
