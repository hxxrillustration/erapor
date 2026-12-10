<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Semester extends Model
{
    protected $fillable = ['academic_year_id', 'name', 'term', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function reportCards(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ReportCard::class);
    }

    public function getLabelAttribute(): string
    {
        return $this->name.' - '.$this->academicYear?->name;
    }

    public static function active(): ?self
    {
        return static::where('is_active', true)->first()
            ?? static::orderByDesc('id')->first();
    }
}
