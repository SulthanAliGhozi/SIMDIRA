<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Meeting extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'created_by',
        'title',
        'location',
        'start_at',
        'end_at',
        'attendance_code',
        'attendance_expires_at',
        'raw_notes',
        'ai_summary',
        'action_items',
        'google_event_id',
    ];

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'attendance_expires_at' => 'datetime',
            'action_items' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Meeting $meeting) {
            if (empty($meeting->cabinet_id)) {
                $meeting->cabinet_id = Cabinet::active()?->id;
            }
            if (empty($meeting->created_by) && auth()->check()) {
                $meeting->created_by = auth()->id();
            }
            if (empty($meeting->attendance_code)) {
                $meeting->attendance_code = 'RPT-' . strtoupper(Str::random(6));
            }
            if (empty($meeting->attendance_expires_at) && $meeting->end_at) {
                $meeting->attendance_expires_at = $meeting->end_at->copy()->addHour();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'location', 'start_at', 'end_at', 'attendance_code'])
            ->logOnlyDirty()
            ->useLogName('rapat');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class);
    }
}
