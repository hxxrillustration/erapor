<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    protected $fillable = ['name', 'group_name', 'level', 'kkm', 'competency', 'sort'];

    public function knowledgeScores(): HasMany
    {
        return $this->hasMany(KnowledgeScore::class);
    }

    public function skillsScores(): HasMany
    {
        return $this->hasMany(SkillScore::class);
    }

    public function effectiveKkm(): int
    {
        return (int) ($this->kkm ?: SchoolSetting::current()->kkm);
    }
}
