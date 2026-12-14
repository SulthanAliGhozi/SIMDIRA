<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Event extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'division_id',
        'schedule_tag_id',
        'created_by',
        'title',
        'slug',
        'description',
        'poster',
        'location',
        'start_at',
        'end_at',
        'is_full_day',
        'quota',
        'ticket_price',
        'budget_proposed',
        'is_public_registration',
        'status',
        'approval_notes',
        'google_event_id',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'is_full_day' => 'boolean',
            'is_public_registration' => 'boolean',
            'quota' => 'integer',
            'ticket_price' => 'integer',
            'budget_proposed' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Event $event) {
            if (empty($event->slug)) {
                $event->slug = Str::slug($event->title) . '-' . Str::lower(Str::random(4));
            }
            if (empty($event->cabinet_id)) {
                $event->cabinet_id = Cabinet::active()?->id;
            }
            if (empty($event->created_by) && auth()->check()) {
                $event->created_by = auth()->id();
            }
        });

        static::saving(function (Event $event) {
            $tag = $event->schedule_tag_id ? ScheduleTag::find($event->schedule_tag_id) : null;
            if ($tag && ($tag->is_full_day_lock || $tag->is_blackout)) {
                $event->is_full_day = true;
            }
            if ($tag?->is_blackout) {
                $event->is_public_registration = false;
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'start_at', 'end_at', 'is_full_day', 'status', 'budget_proposed', 'ticket_price', 'quota'])
            ->logOnlyDirty()
            ->useLogName('proker');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function scheduleTag(): BelongsTo
    {
        return $this->belongsTo(ScheduleTag::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getRegisteredCountAttribute(): int
    {
        if (array_key_exists('active_registrations_count', $this->attributes)) {
            return (int) $this->attributes['active_registrations_count'];
        }

        return $this->registrations()
            ->whereIn('payment_status', ['free', 'paid', 'pending'])
            ->count();
    }

    public function getRemainingQuotaAttribute(): int
    {
        if ($this->quota <= 0) {
            return 9999;
        }

        $registered = array_key_exists('active_registrations_count', $this->attributes)
            ? (int) $this->attributes['active_registrations_count']
            : $this->registered_count;

        return max(0, $this->quota - $registered);
    }

    public function getIsBlackoutAttribute(): bool
    {
        return (bool) $this->scheduleTag?->is_blackout;
    }
}
