<?php

namespace Tests\Feature;

use App\Models\ReportCard;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ERaporTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }

    public function test_homeroom_can_login_with_seeded_password(): void
    {
        $this->post('/login', ['username' => 'fiviani3', 'password' => 'guru3'])
            ->assertRedirect('/dashboard');

        $this->assertAuthenticated();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->post('/login', ['username' => 'liviana', 'password' => 'salah'])
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_homeroom_cannot_open_another_class_report(): void
    {
        $card = ReportCard::whereHas('student', fn ($q) => $q->where('nis', '1158'))->firstOrFail();

        $this->actingAs($this->user('liviana'))
            ->get("/rapor/{$card->id}/edit")
            ->assertForbidden();

        $this->actingAs($this->user('liviana'))
            ->put("/rapor/{$card->id}", ['spiritual_predikat' => 'Baik'])
            ->assertForbidden();
    }

    public function test_homeroom_student_list_only_contains_own_class(): void
    {
        $class9 = SchoolClass::where('level', 9)->firstOrFail();

        $response = $this->actingAs($this->user('liviana'))->get('/siswa?class_id='.$class9->id);
        $response->assertOk();
        $response->assertDontSee('Ang chaifang');
    }

    public function test_saving_scores_updates_predicate_average_and_status(): void
    {
        $card = ReportCard::whereHas('student', fn ($q) => $q->where('nis', '1160'))->first();
        if (! $card) {
            $student = Student::where('nis', '1160')->firstOrFail();
            $semester = Semester::active();
            $card = GradeService::make()->ensureCard($student, $semester);
        }

        $subject = \App\Models\Subject::where('level', 9)->firstOrFail();

        $this->actingAs($this->user('azizah'))
            ->put("/rapor/{$card->id}", [
                'spiritual_predikat' => 'Baik',
                'spiritual_deskripsi' => 'Sikap spiritual baik.',
                'sosial_predikat' => 'Baik',
                'sosial_deskripsi' => 'Sikap sosial baik.',
                'knowledge' => [$subject->id => ['score' => 95]],
                'skill' => [$subject->id => ['score' => 70]],
                'sakit' => 2,
                'izin' => 1,
                'alpha' => 0,
            ])->assertRedirect(route('reports.edit', $card));

        $this->assertDatabaseHas('knowledge_scores', [
            'report_card_id' => $card->id,
            'subject_id' => $subject->id,
            'score' => 95,
            'predikat' => 'A',
        ]);

        $this->assertDatabaseHas('skills_scores', [
            'report_card_id' => $card->id,
            'subject_id' => $subject->id,
            'predikat' => 'C',
        ]);

        $card->refresh();
        $this->assertSame(82.5, $card->average);
        $this->assertSame('proses', $card->status);
    }

    public function test_automatic_description_endpoint_returns_predicate(): void
    {
        $card = ReportCard::whereHas('student', fn ($q) => $q->where('nis', '1158'))->firstOrFail();
        $subject = \App\Models\Subject::where('level', 9)->firstOrFail();

        $this->actingAs($this->user('azizah'))
            ->getJson("/rapor/{$card->id}/deskripsi?subject_id={$subject->id}&score=85&type=pengetahuan")
            ->assertOk()
            ->assertJsonPath('predikat', 'B')
            ->assertJsonPath('description', fn ($value) => str_contains($value, 'pengetahuan'));
    }

    public function test_ranking_gives_same_rank_for_equal_average(): void
    {
        $class = SchoolClass::where('level', 9)->firstOrFail();
        $semester = Semester::active();

        ReportCard::where('class_id', $class->id)->update(['average' => 85.00]);
        GradeService::make()->recalculateRanking($class, $semester);

        $ranks = ReportCard::where('class_id', $class->id)->pluck('rank')->all();
        $this->assertSame([1, 1], $ranks);
    }

    public function test_incomplete_report_is_not_ranked(): void
    {
        $class = SchoolClass::where('level', 9)->firstOrFail();
        $semester = Semester::active();
        $student = Student::where('nis', '1160')->firstOrFail();
        $card = GradeService::make()->ensureCard($student, $semester);

        GradeService::make()->recalculateRanking($class, $semester);

        $this->assertNull(ReportCard::find($card->id)->rank);
        $this->assertNotNull(ReportCard::where('student_id', '!=', $card->student_id)->first()->rank);
    }

    public function test_headmaster_can_approve_report(): void
    {
        $card = ReportCard::where('status', 'lengkap')->firstOrFail();

        $this->actingAs($this->user('kepsek'))
            ->post("/rapor/{$card->id}/sahkan")
            ->assertRedirect();

        $this->assertSame('disahkan', $card->refresh()->status);
    }

    public function test_homeroom_cannot_approve_report(): void
    {
        $card = ReportCard::where('status', 'lengkap')->firstOrFail();

        $this->actingAs($this->user('azizah'))
            ->post("/rapor/{$card->id}/sahkan")
            ->assertForbidden();
    }

    public function test_report_can_be_exported_as_pdf_and_word(): void
    {
        $card = ReportCard::whereHas('student', fn ($q) => $q->where('nis', '1158'))->firstOrFail();
        $user = $this->user('azizah');

        $this->actingAs($user)->get("/rapor/{$card->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($user)->get("/rapor/{$card->id}/word")
            ->assertOk();
    }
}
