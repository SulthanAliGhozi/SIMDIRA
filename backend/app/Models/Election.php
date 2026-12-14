<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Election extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'title',
        'slug',
        'description',
        'start_at',
        'end_at',
        'is_active',
        'show_live_results',
        'voter_scope',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_active' => 'boolean',
            'show_live_results' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $el) {
            if (empty($el->slug)) {
                $el->slug = Str::slug($el->title) . '-' . strtolower(Str::random(4));
            }
            if (empty($el->cabinet_id)) {
                $el->cabinet_id = Cabinet::active()?->id;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'start_at', 'end_at', 'is_active', 'show_live_results'])
            ->logOnlyDirty()
            ->useLogName('pemira');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(ElectionCandidate::class)->orderBy('candidate_number');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->is_active && now()->between($this->start_at, $this->end_at);
    }
}
