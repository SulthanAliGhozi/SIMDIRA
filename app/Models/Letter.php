<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Letter extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'created_by',
        'type',
        'category_code',
        'letter_number',
        'subject',
        'sender_or_recipient',
        'letter_date',
        'content',
        'file_path',
    ];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Letter $letter) {
            if (empty($letter->cabinet_id)) {
                $letter->cabinet_id = Cabinet::active()?->id;
            }
            if (empty($letter->created_by) && auth()->check()) {
                $letter->created_by = auth()->id();
            }
            if (empty($letter->letter_date)) {
                $letter->letter_date = now()->toDateString();
            }
            if (empty($letter->letter_number)) {
                $letter->letter_number = ($letter->type ?? 'outgoing') === 'incoming'
                    ? static::generateIncomingReference($letter->cabinet_id, $letter->letter_date)
                    : static::generateNumber(
                        $letter->cabinet_id,
                        $letter->category_code ?: 'EXT',
                        $letter->letter_date
                    );
            }
        });
    }

    public static function generateIncomingReference(?int $cabinetId, $date = null): string
    {
        $carbon = $date ? \Carbon\Carbon::parse($date) : now();
        $year = $carbon->format('Y');
        $count = static::where('cabinet_id', $cabinetId)
            ->where('type', 'incoming')
            ->whereYear('letter_date', $year)
            ->count() + 1;

        do {
            $candidate = sprintf('SM-%s-%04d', $year, $count);
            $exists = static::where('letter_number', $candidate)->exists();
            $count++;
        } while ($exists);

        return $candidate;
    }

    public static function generateNumber(?int $cabinetId, string $categoryCode = 'EXT', $date = null): string
    {
        $carbon = $date ? \Carbon\Carbon::parse($date) : now();
        $romans = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $monthRoman = $romans[(int) $carbon->format('n')] ?? 'I';
        $year = $carbon->format('Y');
        $org = strtoupper(config('simdira.organization_name', 'HIMADIRA'));

        $count = static::where('cabinet_id', $cabinetId)
            ->where('type', 'outgoing')
            ->whereYear('letter_date', $year)
            ->count() + 1;

        do {
            $candidate = sprintf('%03d/%s/%s/%s/%s', $count, strtoupper($categoryCode), $org, $monthRoman, $year);
            $exists = static::where('letter_number', $candidate)->exists();
            $count++;
        } while ($exists);

        return $candidate;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['type', 'category_code', 'letter_number', 'subject', 'sender_or_recipient'])
            ->logOnlyDirty()
            ->useLogName('persuratan');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
