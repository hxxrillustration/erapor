<?php

namespace App\Services;

use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Subject;
use Illuminate\Support\Collection;

class GradeService
{
    public function __construct(protected SchoolSetting $settings) {}

    public static function make(): self
    {
        return new self(SchoolSetting::current());
    }

    public function predikat(?float $score): ?string
    {
        return $this->settings->predikatFor($score);
    }

    public function kualitas(?string $predikat, string $type = 'pengetahuan'): string
    {
        $map = [
            'A' => 'sangat baik',
            'B' => 'baik',
            'C' => 'cukup baik',
            'D' => 'perlu bimbingan',
        ];
        $kualitas = $map[$predikat] ?? 'baik';

        return $type === 'keterampilan'
            ? 'Memiliki penguasaan keterampilan '.$kualitas
            : 'Memiliki penguasaan pengetahuan '.$kualitas;
    }

    /** Deskripsi otomatis: kualitas predikat + kompetensi mata pelajaran. */
    public function autoDescription(Subject $subject, ?float $score, string $type = 'pengetahuan'): string
    {
        $predikat = $this->predikat($score);
        $text = $this->kualitas($predikat, $type);
        $kompetensi = trim((string) $subject->competency);

        if ($kompetensi !== '') {
            $text .= ', terutama dalam '.$kompetensi;
        }

        if ($score !== null && $score < $subject->effectiveKkm()) {
            $text .= '. Perlu meningkatkan pemahaman materi';
        }

        return $text;
    }

    /** Mata pelajaran yang berlaku untuk tingkat kelas report card. */
    public function subjectsFor(ReportCard $card): Collection
    {
        return Subject::where('level', $card->schoolClass->level)
            ->orderBy('group_name')
            ->orderBy('sort')
            ->orderBy('name')
            ->get();
    }

    public function syncPredikat(ReportCard $card): void
    {
        foreach ($card->knowledgeScores as $row) {
            $row->predikat = $this->predikat($row->score);
            $row->save();
        }
        foreach ($card->skillScores as $row) {
            $row->predikat = $this->predikat($row->score);
            $row->save();
        }
    }

    public function isComplete(ReportCard $card): bool
    {
        $card->loadMissing(['knowledgeScores', 'skillScores', 'attitudes', 'attendance']);
        $subjects = $this->subjectsFor($card);

        if ($subjects->isEmpty()) {
            return false;
        }

        $knowledge = $card->knowledgeScores->keyBy('subject_id');
        $skills = $card->skillScores->keyBy('subject_id');

        foreach ($subjects as $subject) {
            if (! isset($knowledge[$subject->id]) || $knowledge[$subject->id]->score === null) {
                return false;
            }
            if (! isset($skills[$subject->id]) || $skills[$subject->id]->score === null) {
                return false;
            }
        }

        $types = $card->attitudes->pluck('type')->all();
        if (! in_array('spiritual', $types, true) || ! in_array('sosial', $types, true)) {
            return false;
        }

        if (! $card->attendance) {
            return false;
        }

        return true;
    }

    /** Hitung rata-rata dan perbarui status pengisian. */
    public function recalculate(ReportCard $card): ReportCard
    {
        $card->loadMissing(['knowledgeScores', 'skillScores', 'attitudes', 'attendance']);

        $scores = $card->knowledgeScores->pluck('score')
            ->merge($card->skillScores->pluck('score'))
            ->filter(fn ($value) => $value !== null);

        $card->average = $scores->isEmpty() ? null : round($scores->avg(), 2);

        if ($card->status !== 'disahkan') {
            if ($this->isComplete($card)) {
                $card->status = 'lengkap';
            } elseif ($scores->isNotEmpty() || $card->attitudes->isNotEmpty()) {
                $card->status = 'proses';
            } else {
                $card->status = 'belum';
            }
        }

        $card->save();

        return $card;
    }

    /** Peringkat kelas; rata-rata sama mendapat peringkat sama. */
    public function recalculateRanking(SchoolClass $class, ?Semester $semester = null): void
    {
        if (! $this->settings->ranking_enabled) {
            return;
        }

        $semester = $semester ?: Semester::active();
        if (! $semester) {
            return;
        }

        $cards = ReportCard::where('class_id', $class->id)
            ->where('semester_id', $semester->id)
            ->whereNotNull('average')
            ->whereIn('status', ['lengkap', 'disahkan'])
            ->orderByDesc('average')
            ->get();

        $previousAverage = null;
        $previousRank = 0;

        foreach ($cards as $index => $card) {
            $rank = ($previousAverage !== null && (float) $card->average === $previousAverage)
                ? $previousRank
                : $index + 1;

            $card->rank = $rank;
            $card->save();

            $previousAverage = (float) $card->average;
            $previousRank = $rank;
        }

        ReportCard::where('class_id', $class->id)
            ->where('semester_id', $semester->id)
            ->whereNotIn('status', ['lengkap', 'disahkan'])
            ->update(['rank' => null]);
    }

    /** Pastikan report card ada untuk siswa + semester. */
    public function ensureCard($student, Semester $semester): ReportCard
    {
        return ReportCard::firstOrCreate(
            ['student_id' => $student->id, 'semester_id' => $semester->id],
            [
                'class_id' => $student->class_id,
                'academic_year_id' => $semester->academic_year_id,
                'homeroom_teacher_id' => $student->schoolClass?->homeroom_teacher_id,
                'template_id' => \App\Models\ReportTemplate::forLevel(
                    $student->schoolClass?->level ?? 1,
                    $student->schoolClass?->jenjang ?? 'SD'
                )?->id,
                'status' => 'belum',
            ]
        );
    }
}
