<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class OprecApplication extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'oprec_batch_id',
        'user_id',
        'application_code',
        'name',
        'nim',
        'email',
        'phone',
        'first_division_id',
        'second_division_id',
        'accepted_division_id',
        'committee_division_choice',
        'motivation',
        'cv_path',
        'ktm_path',
        'status',
        'interview_score',
        'interview_notes',
        'promoted_user_id',
    ];

    protected function casts(): array
    {
        return [
            'interview_score' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (OprecApplication $app) {
            if (empty($app->application_code)) {
                $app->application_code = 'OPR-' . now()->format('Y') . '-' . strtoupper(Str::random(5));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['application_code', 'name', 'nim', 'status', 'interview_score', 'accepted_division_id', 'committee_division_choice', 'promoted_user_id'])
            ->logOnlyDirty()
            ->useLogName('oprec');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(OprecBatch::class, 'oprec_batch_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function firstDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'first_division_id');
    }

    public function secondDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'second_division_id');
    }

    public function acceptedDivision(): BelongsTo
    {
        return $this->belongsTo(Division::class, 'accepted_division_id');
    }

    public function promotedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'promoted_user_id');
    }
}
