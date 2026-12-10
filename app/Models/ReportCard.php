<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ReportCard extends Model
{
    protected $fillable = [
        'student_id', 'class_id', 'academic_year_id', 'semester_id', 'homeroom_teacher_id',
        'template_id', 'status', 'average', 'rank', 'approved_by', 'approved_at',
    ];

    protected $casts = ['approved_at' => 'datetime', 'average' => 'float'];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function homeroomTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'homeroom_teacher_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ReportTemplate::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function attitudes(): HasMany
    {
        return $this->hasMany(Attitude::class);
    }

    public function spiritual(): HasOne
    {
        return $this->hasOne(Attitude::class)->where('type', 'spiritual');
    }

    public function sosial(): HasOne
    {
        return $this->hasOne(Attitude::class)->where('type', 'sosial');
    }

    public function knowledgeScores(): HasMany
    {
        return $this->hasMany(KnowledgeScore::class);
    }

    public function skillScores(): HasMany
    {
        return $this->hasMany(SkillScore::class);
    }

    public function extracurriculars(): HasMany
    {
        return $this->hasMany(Extracurricular::class)->orderBy('sort');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class)->orderBy('sort');
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class);
    }

    public function homeroomNote(): HasOne
    {
        return $this->hasOne(HomeroomNote::class);
    }

    public function parentResponse(): HasOne
    {
        return $this->hasOne(ParentResponse::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'belum' => 'Belum diisi',
            'proses' => 'Sedang dikerjakan',
            'lengkap' => 'Sudah lengkap',
            'disahkan' => 'Sudah disahkan',
            default => ucfirst($this->status),
        };
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'belum' => 'secondary',
            'proses' => 'warning',
            'lengkap' => 'success',
            'disahkan' => 'primary',
            default => 'secondary',
        };
    }
}
