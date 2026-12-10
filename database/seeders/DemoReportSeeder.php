<?php

namespace Database\Seeders;

use App\Models\Attitude;
use App\Models\Attendance;
use App\Models\ReportCard;
use App\Models\ReportTemplate;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Services\GradeService;
use Illuminate\Database\Seeder;

class DemoReportSeeder extends Seeder
{
    public function run(): void
    {
        $semester = Semester::where('term', 'genap')->first();
        $class = SchoolClass::where('level', 9)->first();

        if (! $semester || ! $class) {
            return;
        }

        $service = GradeService::make();

        $this->seedCard('1158', [
            'Pendidikan Agama dan Budi Pekerti' => [90, 90],
            'Pendidikan Pancasila dan Kewarganegaraan' => [90, 90],
            'Bahasa Indonesia' => [98, 98],
            'Bahasa Inggris' => [85, 85],
            'Matematika (Umum)' => [79, 79],
            'Ilmu Pengetahuan Alam (IPA)' => [88, 88],
            'Ilmu Pengetahuan Sosial (IPS)' => [85, 85],
            'Seni dan Budaya' => [87, 87],
            'Pendidikan Jasmani, Olahraga, dan Kesehatan' => [85, 85],
            'Prakarya' => [92, 92],
            'Bahasa Mandarin' => [83, 83],
            'Informatika' => [98, 98],
        ], ['sakit' => 1, 'izin' => 0, 'alpha' => 0], 'Tingkatkan terus prestasi belajar dan tetap disiplin dalam mengikuti kegiatan sekolah.');

        $this->seedCard('1159', [
            'Pendidikan Agama dan Budi Pekerti' => [90, 90],
            'Pendidikan Pancasila dan Kewarganegaraan' => [78, 78],
            'Bahasa Indonesia' => [85, 85],
            'Bahasa Inggris' => [80, 80],
            'Matematika (Umum)' => [80, 80],
            'Ilmu Pengetahuan Alam (IPA)' => [85, 85],
            'Ilmu Pengetahuan Sosial (IPS)' => [85, 85],
            'Seni dan Budaya' => [81, 81],
            'Pendidikan Jasmani, Olahraga, dan Kesehatan' => [83, 83],
            'Prakarya' => [88, 88],
            'Bahasa Mandarin' => [89, 89],
            'Informatika' => [80, 80],
        ], ['sakit' => 3, 'izin' => 2, 'alpha' => 0], 'Pertahankan hasil belajar dan lebih aktif dalam diskusi kelas.');

        $service->recalculateRanking($class, $semester);
    }

    protected function seedCard(string $nis, array $scores, array $attendance, string $note): void
    {
        $student = Student::where('nis', $nis)->first();
        $semester = Semester::where('term', 'genap')->first();

        if (! $student || ! $semester || ReportCard::where('student_id', $student->id)->where('semester_id', $semester->id)->exists()) {
            return;
        }

        $service = GradeService::make();

        $card = ReportCard::create([
            'student_id' => $student->id,
            'class_id' => $student->class_id,
            'academic_year_id' => $semester->academic_year_id,
            'semester_id' => $semester->id,
            'homeroom_teacher_id' => $student->schoolClass?->homeroom_teacher_id,
            'template_id' => ReportTemplate::forLevel(9, 'SMP')?->id,
            'status' => 'proses',
        ]);

        foreach ($scores as $name => [$knowledge, $skill]) {
            $subject = Subject::where('level', 9)->where('name', $name)->first();
            if (! $subject) {
                continue;
            }

            $card->knowledgeScores()->create([
                'subject_id' => $subject->id,
                'score' => $knowledge,
                'predikat' => $service->predikat($knowledge),
                'deskripsi' => $service->autoDescription($subject, $knowledge, 'pengetahuan'),
            ]);

            $card->skillScores()->create([
                'subject_id' => $subject->id,
                'score' => $skill,
                'predikat' => $service->predikat($skill),
                'deskripsi' => $service->autoDescription($subject, $skill, 'keterampilan'),
            ]);
        }

        Attitude::create([
            'report_card_id' => $card->id,
            'type' => 'spiritual',
            'predikat' => 'Baik',
            'deskripsi' => 'Memiliki sikap spiritual Baik, antara lain konsisten dalam bersyukur atas nikmat dan karunia Tuhan, berdoa, menjalankan ibadah, memberi salam, dan mensyukuri kemampuan manusia dalam mengendalikan diri.',
        ]);

        Attitude::create([
            'report_card_id' => $card->id,
            'type' => 'sosial',
            'predikat' => 'Baik',
            'deskripsi' => 'Memiliki sikap sosial Baik, antara lain konsisten dalam jujur, percaya diri, disiplin, tanggung jawab, dan santun.',
        ]);

        $card->extracurriculars()->createMany([
            ['name' => 'Pramuka', 'predikat' => 'Baik', 'keterangan' => 'Aktif mengikuti kegiatan', 'sort' => 1],
            ['name' => 'Futsal', 'predikat' => 'Baik', 'keterangan' => 'Anggota tim sekolah', 'sort' => 2],
        ]);

        $card->achievements()->createMany([
            ['jenis' => 'Olimpiade Matematika', 'keterangan' => 'Juara 2 tingkat kota', 'sort' => 1],
        ]);

        Attendance::create(['report_card_id' => $card->id] + $attendance);
        $card->homeroomNote()->create(['note' => $note]);
        $card->parentResponse()->create(['response' => 'Terima kasih atas bimbingan guru. Kami akan mendampingi belajar di rumah.']);

        $service->recalculate($card);
    }
}
