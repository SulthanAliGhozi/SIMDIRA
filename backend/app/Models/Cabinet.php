<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Cabinet extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_active',
        'vision',
        'mission',
        'philosophy',
        'logo_path',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Cabinet $cabinet) {
            User::resetActiveCabinetCache();

            if ($cabinet->is_active) {
                static::where('id', '!=', $cabinet->id)->update(['is_active' => false]);

                $orgShort = OrganizationSetting::getValue('org_name', 'HIMADIRA') ?: 'HIMADIRA';
                OrganizationSetting::setValue('cabinet_name', $cabinet->short_name);
                if ($cabinet->start_date) {
                    OrganizationSetting::setValue('cabinet_period', $cabinet->start_date->format('Y'));
                }
                if (filled($cabinet->logo_path)) {
                    OrganizationSetting::setValue('logo_cabinet', $cabinet->logo_path);
                }
                OrganizationSetting::setValue('footer_copyright', "{$orgShort} Telkom University · {$cabinet->short_name}");
            }
        });
    }

    public static function active(): ?self
    {
        try {
            return static::where('is_active', true)->first() ?? static::latest('start_date')->first();
        } catch (\Throwable) {
            return null;
        }
    }

    public function getShortNameAttribute(): string
    {
        $name = trim((string) $this->name);
        if (str_contains($name, '·')) {
            $parts = array_map('trim', explode('·', $name));

            return end($parts) ?: $name;
        }
        if (str_contains($name, '—')) {
            $parts = array_map('trim', explode('—', $name));

            return end($parts) ?: $name;
        }

        return $name;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'start_date', 'end_date', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('kabinet');
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(Meeting::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function cashDues(): HasMany
    {
        return $this->hasMany(CashDue::class);
    }

    public function letters(): HasMany
    {
        return $this->hasMany(Letter::class);
    }

    public function archives(): HasMany
    {
        return $this->hasMany(Archive::class);
    }

    public function oprecBatches(): HasMany
    {
        return $this->hasMany(OprecBatch::class);
    }
}
