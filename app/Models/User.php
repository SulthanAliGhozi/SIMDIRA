<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'nim',
        'email',
        'phone',
        'password',
        'division_id',
        'position',
        'avatar',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_active && $this->hasAnyRole([
            'super_admin',
            'pimpinan',
            'kepala_biro',
            'biro_adkeu',
            'biro_mo',
            'biro_minfo',
            'ketua_departemen',
            'wakil_departemen',
            'pengurus',
        ]);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (blank($this->avatar)) {
            return null;
        }

        if (str_starts_with($this->avatar, 'http://') || str_starts_with($this->avatar, 'https://')) {
            return $this->avatar;
        }

        return asset('storage/' . ltrim($this->avatar, '/'));
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['name', 'username', 'nim', 'email', 'phone', 'division_id', 'position', 'is_active'])
            ->logOnlyDirty()
            ->useLogName('pengurus');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function meetingAttendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class);
    }

    public function cashDues(): HasMany
    {
        return $this->hasMany(CashDue::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    protected static ?int $cachedActiveCabinetId = null;

    protected static bool $hasResolvedActiveCabinet = false;

    /** @var array<int, int> */
    protected static array $cabinetMeetingCountCache = [];

    public static function resetActiveCabinetCache(): void
    {
        self::$cachedActiveCabinetId = null;
        self::$hasResolvedActiveCabinet = false;
        self::$cabinetMeetingCountCache = [];
    }

    public static function resolveActiveCabinetId(): ?int
    {
        if (! self::$hasResolvedActiveCabinet) {
            self::$cachedActiveCabinetId = Cabinet::active()?->id;
            self::$hasResolvedActiveCabinet = true;
        }

        return self::$cachedActiveCabinetId;
    }

    public static function activeCabinetMeetingCount(int $cabinetId): int
    {
        if (! array_key_exists($cabinetId, self::$cabinetMeetingCountCache)) {
            self::$cabinetMeetingCountCache[$cabinetId] = Meeting::where('cabinet_id', $cabinetId)->count();
        }

        return self::$cabinetMeetingCountCache[$cabinetId];
    }

    public function getAttendanceRateAttribute(): float
    {
        $cabinetId = self::resolveActiveCabinetId();
        if (! $cabinetId) {
            return 0.0;
        }

        $totalMeetings = self::activeCabinetMeetingCount($cabinetId);
        if ($totalMeetings === 0) {
            return 0.0;
        }

        if (array_key_exists('active_cabinet_attended_count', $this->attributes)) {
            $attended = (int) $this->attributes['active_cabinet_attended_count'];
        } else {
            $attended = $this->meetingAttendances()
                ->where('status', 'hadir')
                ->whereHas('meeting', fn ($q) => $q->where('cabinet_id', $cabinetId))
                ->count();
        }

        return round(($attended / $totalMeetings) * 100, 1);
    }
}
