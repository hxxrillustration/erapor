<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SkillScore extends Model
{
    protected $table = 'skills_scores';

    protected $fillable = ['report_card_id', 'subject_id', 'score', 'predikat', 'deskripsi'];

    protected $casts = ['score' => 'float'];

    public function reportCard(): BelongsTo
    {
        return $this->belongsTo(ReportCard::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
