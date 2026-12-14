<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Gallery extends Model
{
    use LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'division_id',
        'event_id',
        'title',
        'slug',
        'category',
        'description',
        'event_date',
        'location',
        'cover_image',
        'photos',
        'google_drive_url',
        'photographer',
        'is_featured',
        'is_published',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'photos' => 'array',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Gallery $gallery) {
            if (empty($gallery->slug)) {
                $gallery->slug = Str::slug($gallery->title) . '-' . Str::lower(Str::random(4));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'category', 'event_date', 'is_published', 'is_featured'])
            ->logOnlyDirty();
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Return all unique photos including cover image.
     *
     * @return array<int, string>
     */
    public function allPhotos(): array
    {
        $items = [];
        if (filled($this->cover_image)) {
            $items[] = $this->cover_image;
        }
        if (is_array($this->photos)) {
            foreach ($this->photos as $p) {
                if (is_string($p) && trim($p) !== '' && ! in_array($p, $items, true)) {
                    $items[] = $p;
                }
            }
        }

        return $items;
    }
}
