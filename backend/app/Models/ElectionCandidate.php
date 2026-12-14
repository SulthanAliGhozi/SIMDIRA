<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ElectionCandidate extends Model
{
    use HasFactory;

    protected $fillable = [
        'election_id',
        'candidate_number',
        'chair_name',
        'vice_name',
        'tagline',
        'photo',
        'vision',
        'mission',
        'work_programs',
    ];

    protected function casts(): array
    {
        return [
            'candidate_number' => 'integer',
            'work_programs' => 'array',
        ];
    }

    public function election(): BelongsTo
    {
        return $this->belongsTo(Election::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ElectionVote::class, 'election_candidate_id');
    }
}
