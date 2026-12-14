<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Archive extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'cabinet_id',
        'uploaded_by',
        'title',
        'category',
        'description',
        'file_path',
    ];

    protected static function booted(): void
    {
        static::creating(function (Archive $archive) {
            if (empty($archive->cabinet_id)) {
                $archive->cabinet_id = Cabinet::active()?->id;
            }
            if (empty($archive->uploaded_by) && auth()->check()) {
                $archive->uploaded_by = auth()->id();
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['title', 'category', 'file_path'])
            ->logOnlyDirty()
            ->useLogName('arsip');
    }

    public function cabinet(): BelongsTo
    {
        return $this->belongsTo(Cabinet::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
