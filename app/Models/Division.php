<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Division extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'slug',
        'code',
        'unit_type',
        'description',
        'banner_photo',
        'work_programs',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'work_programs' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Division $division) {
            if (empty($division->slug)) {
                $division->slug = Str::slug($division->name);
            }
            if (empty($division->code)) {
                $division->code = strtoupper(Str::substr(preg_replace('/[^A-Za-z]/', '', $division->name), 0, 5));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'code', 'description'])
            ->logOnlyDirty()
            ->useLogName('divisi');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }
}
