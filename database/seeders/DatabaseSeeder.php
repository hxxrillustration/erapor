<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ReportTemplate;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\SchoolSetting;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'Admin', 'slug' => 'admin'],
            ['name' => 'Wali Kelas', 'slug' => 'wali_kelas'],
            ['name' => 'Kepala Sekolah', 'slug' => 'kepala_sekolah'],
        ])->mapWithKeys(fn ($role) => [$role['slug'] => Role::create($role)]);

        SchoolSetting::create([
            'name' => 'SMP PASUNDAN MEDAN',
            'address' => 'Jl. Pasundan No.98 Medan',
            'phone' => '061-1234567',
            'email' => 'info@smppasundan.sch.id',
            'headmaster_name' => 'Drs. Baruara',
            'headmaster_nip' => '19650101 199003 1 001',
            'headmaster_name_sd' => 'Saiful Bachri, S.T',
            'headmaster_name_smp' => 'Agus Julio Siboro, S.Pd',
            'city' => 'Medan',
            'kkm' => 70,
            'predikat_rules' => [
                ['min' => 90, 'label' => 'A'],
                ['min' => 80, 'label' => 'B'],
                ['min' => 70, 'label' => 'C'],
                ['min' => 0, 'label' => 'D'],
            ],
            'ranking_enabled' => true,
        ]);

        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-07-14',
            'end_date' => '2026-06-20',
            'is_active' => true,
        ]);

        $ganjil = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Semester 1 (Ganjil)',
            'term' => 'ganjil',
            'is_active' => false,
        ]);

        Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Semester 2 (Genap)',
            'term' => 'genap',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Administrator',
            'username' => 'admin',
            'email' => 'admin@erapor.local',
            'password' => 'admin123',
            'role_id' => $roles['admin']->id,
        ]);

        User::create([
            'name' => 'Drs. Baruara',
            'username' => 'kepsek',
            'email' => 'kepsek@erapor.local',
            'password' => 'kepsek123',
            'role_id' => $roles['kepala_sekolah']->id,
        ]);

        ReportTemplate::create([
            'name' => 'Template Standar SD/SMP',
            'jenjang' => 'ALL',
            'level' => null,
            'sections' => ReportTemplate::DEFAULT_SECTIONS,
            'is_active' => true,
        ]);

        $homerooms = [
            ['level' => 1, 'jenjang' => 'SD', 'name' => 'Liviana', 'username' => 'liviana', 'password' => 'guru1'],
            ['level' => 2, 'jenjang' => 'SD', 'name' => 'Mersia', 'username' => 'mersia', 'password' => 'guru2'],
            ['level' => 3, 'jenjang' => 'SD', 'name' => 'Fiviani', 'username' => 'fiviani3', 'password' => 'guru3'],
            ['level' => 4, 'jenjang' => 'SD', 'name' => 'Luthfi', 'username' => 'luthfi', 'password' => 'guru4'],
            ['level' => 5, 'jenjang' => 'SD', 'name' => 'Agus', 'username' => 'agus', 'password' => 'guru5'],
            ['level' => 6, 'jenjang' => 'SD', 'name' => 'Fiviani', 'username' => 'fiviani6', 'password' => 'guru6'],
            ['level' => 7, 'jenjang' => 'SMP', 'name' => 'Frans', 'username' => 'frans', 'password' => 'smp1'],
            ['level' => 8, 'jenjang' => 'SMP', 'name' => 'Saiful', 'username' => 'saiful', 'password' => 'smp2'],
            ['level' => 9, 'jenjang' => 'SMP', 'name' => 'Azizah', 'username' => 'azizah', 'password' => 'smp3'],
        ];

        foreach ($homerooms as $data) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['username'].'@erapor.local',
                'password' => $data['password'],
                'role_id' => $roles['wali_kelas']->id,
            ]);

            $teacher = Teacher::create(['user_id' => $user->id, 'name' => $data['name']]);

            SchoolClass::create([
                'name' => 'Kelas '.$data['level'],
                'level' => $data['level'],
                'jenjang' => $data['jenjang'],
                'homeroom_teacher_id' => $teacher->id,
                'academic_year_id' => $year->id,
            ]);
        }

        foreach ([1, 2, 3, 4, 5, 6] as $level) {
            $this->seedSubjects($level, 'SD');
        }
        foreach ([7, 8, 9] as $level) {
            $this->seedSubjects($level, 'SMP');
        }

        $this->seedStudents();

        $this->call(DemoReportSeeder::class);
    }

    protected function seedSubjects(int $level, string $jenjang): void
    {
        if ($jenjang === 'SD') {
            $subjects = [
                ['Pendidikan Agama dan Budi Pekerti', 'A', 'membiasakan ibadah dan akhlak mulia dalam kehidupan sehari-hari'],
                ['Pendidikan Pancasila dan Kewarganegaraan', 'A', 'memahami makna simbol dan sila Pancasila'],
                ['Bahasa Indonesia', 'A', 'membaca dan menulis teks sederhana'],
                ['Matematika', 'A', 'menyelesaikan operasi hitung bilangan'],
                ['Ilmu Pengetahuan Alam', 'A', 'mengamati makhluk hidup dan lingkungan sekitar'],
                ['Ilmu Pengetahuan Sosial', 'A', 'memahami lingkungan sosial dan budaya'],
                ['Seni dan Budaya', 'B', 'menampilkan karya seni sesuai minat'],
                ['Pendidikan Jasmani, Olahraga, dan Kesehatan', 'B', 'mempraktikkan gerak dasar dan pola hidup sehat'],
                ['Bahasa Inggris', 'B', 'berkomunikasi lisan sederhana dalam bahasa Inggris'],
                ['Bahasa Mandarin', 'B', 'mengenal kosakata dasar bahasa Mandarin'],
            ];
        } else {
            $subjects = [
                ['Pendidikan Agama dan Budi Pekerti', 'A', 'memahami ajaran agama dan penerapannya'],
                ['Pendidikan Pancasila dan Kewarganegaraan', 'A', 'menelaah makna, kedudukan, dan fungsi UUD 1945'],
                ['Bahasa Indonesia', 'A', 'menelaah struktur dan kebahasaan teks berita'],
                ['Bahasa Inggris', 'A', 'menerapkan teks minta perhatian dan mengecek pemahaman'],
                ['Matematika (Umum)', 'A', 'menggeneralisasi barisan bilangan dan barisan konfigurasi'],
                ['Ilmu Pengetahuan Alam (IPA)', 'A', 'menganalisis gerak makhluk hidup dan kesehatan'],
                ['Ilmu Pengetahuan Sosial (IPS)', 'A', 'menelaah keruangan dan interaksi ruang Indonesia dan ASEAN'],
                ['Seni dan Budaya', 'A', 'memahami unsur, prinsip, teknik, dan prosedur menggambar model'],
                ['Pendidikan Jasmani, Olahraga, dan Kesehatan', 'A', 'memahami variasi gerak spesifik permainan bola besar'],
                ['Prakarya', 'A', 'memahami pengolahan bahan lunak'],
                ['Bahasa Mandarin', 'B', 'berkomunikasi menggunakan bahasa Mandarin'],
                ['Informatika', 'B', 'menggunakan perangkat TIK untuk mengolah informasi'],
            ];
        }

        foreach ($subjects as $index => $row) {
            Subject::create([
                'name' => $row[0],
                'group_name' => $row[1],
                'level' => $level,
                'kkm' => $jenjang === 'SMP' ? 70 : 65,
                'competency' => $row[2],
                'sort' => $index + 1,
            ]);
        }
    }

    protected function seedStudents(): void
    {
        $names = [
            'Ahmad Fauzi', 'Siti Rahma', 'Budi Santoso', 'Dewi Lestari', 'Rizky Pratama',
            'Nadia Putri', 'Fajar Nugroho', 'Intan Permata', 'Yoga Saputra', 'Citra Ayu',
        ];

        $nis = 1000;

        foreach (SchoolClass::all() as $class) {
            if ($class->level === 9) {
                continue;
            }

            foreach (array_slice($names, 0, 5) as $index => $name) {
                $nis++;
                Student::create([
                    'class_id' => $class->id,
                    'name' => $name,
                    'nis' => (string) $nis,
                    'nisn' => '00'.(7000000 + $nis),
                    'gender' => $index % 2 === 0 ? 'L' : 'P',
                    'birth_place' => 'Medan',
                    'birth_date' => '2012-0'.(($index % 9) + 1).'-1'.($index % 9),
                    'parent_name' => 'Bapak '.explode(' ', $name)[0],
                    'address' => 'Jl. Pasundan No. '.($index + 10).' Medan',
                ]);
            }
        }

        $class9 = SchoolClass::where('level', 9)->first();

        $students = [
            ['Ang chaifang', '1158', '0117268828', 'L'],
            ['ANGGA SATRIA', '1159', '0115371293', 'L'],
            ['DAVIN', '1160', '0119144311', 'L'],
        ];

        foreach ($students as $row) {
            Student::create([
                'class_id' => $class9->id,
                'name' => $row[0],
                'nis' => $row[1],
                'nisn' => $row[2],
                'gender' => $row[3],
                'birth_place' => 'Medan',
                'birth_date' => '2010-05-12',
                'parent_name' => 'Orang Tua '.$row[0],
                'address' => 'Jl. Pasundan No.98 Medan',
            ]);
        }
    }
}
