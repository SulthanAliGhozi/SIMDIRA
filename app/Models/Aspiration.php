<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Aspiration extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'ticket_code',
        'sender_name',
        'sender_email',
        'is_anonymous',
        'title',
        'content',
        'ai_category',
        'ai_sentiment',
        'ai_urgency',
        'status',
        'official_response',
        'responded_by',
        'responded_at',
    ];

    protected $hidden = [
        'sender_email',
    ];

    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'responded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Aspiration $aspiration) {
            if (empty($aspiration->ticket_code)) {
                $aspiration->ticket_code = 'ASP-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['ticket_code', 'status', 'ai_category', 'ai_urgency', 'official_response'])
            ->logOnlyDirty()
            ->useLogName('aspirasi');
    }

    public function responder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responded_by');
    }

    public function getDisplaySenderAttribute(): string
    {
        return $this->is_anonymous ? 'Anonim' : ($this->sender_name ?: 'Mahasiswa HIMADIRA');
    }
}
