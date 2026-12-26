<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ExamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TeacherOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private function account(string $role, string $name): User
    {
        return User::create([
            'ho_ten' => $name,
            'email' => uniqid('ownership'). '@example.test',
            'mat_khau' => Hash::make('password123'),
            'vai_tro' => $role,
            'trang_thai' => 'hoat_dong',
        ]);
    }

    private function topic(): int
    {
        $subject = DB::table('mon_hoc')->insertGetId(['ten_mon' => 'Tin học']);
        return DB::table('chu_de')->insertGetId(['mon_hoc_id' => $subject, 'ten_chu_de' => 'SQL']);
    }

    private function question(User $owner, int $topic, string $title): int
    {
        $id = DB::table('cau_hoi')->insertGetId([
            'giao_vien_id' => $owner->id, 'chu_de_id' => $topic,
            'noi_dung' => $title, 'muc_do' => 'de',
        ]);
        foreach (['A', 'B', 'C', 'D'] as $i => $answer) {
            DB::table('dap_an')->insert([
                'cau_hoi_id' => $id, 'noi_dung' => $answer, 'la_dap_an_dung' => $i === 0,
            ]);
        }
        return $id;
    }

    private function exam(User $owner, int $topic, int $question, string $title): int
    {
        $id = DB::table('de_thi')->insertGetId([
            'giao_vien_id' => $owner->id, 'chu_de_id' => $topic, 'tieu_de' => $title,
            'thoi_gian_phut' => 30, 'trang_thai' => 'cong_khai',
        ]);
        DB::table('de_thi_cau_hoi')->insert([
            'de_thi_id' => $id, 'cau_hoi_id' => $question, 'diem' => 1, 'thu_tu' => 1,
        ]);
        return $id;
    }

    public function test_teacher_only_sees_own_records_and_cannot_access_other_teacher_records(): void
    {
        $topic = $this->topic();
        $a = $this->account('giao_vien', 'Giáo viên A');
        $b = $this->account('giao_vien', 'Giáo viên B');
        $qa = $this->question($a, $topic, 'Câu A');
        $qb = $this->question($b, $topic, 'Câu B');
        $ea = $this->exam($a, $topic, $qa, 'Đề A');
        $eb = $this->exam($b, $topic, $qb, 'Đề B');
        $sa = $this->account('sinh_vien', 'Người học A');
        $sb = $this->account('sinh_vien', 'Người học B');
        $la = app(ExamService::class)->start($sa->id, $ea);
        $lb = app(ExamService::class)->start($sb->id, $eb);

        $this->actingAs($a)->get('/admin')->assertOk()
            ->assertViewHas('stats', fn ($s) => $s['exams'] === 1 && $s['questions'] === 1 && $s['attempts'] === 1 && $s['users'] === 1);
        $this->get('/admin/de-thi')->assertOk()->assertViewHas('exams', fn ($list) => $list->total() === 1 && (int)$list->first()->id === $ea);
        $this->get('/admin/cau-hoi')->assertOk()->assertViewHas('questions', fn ($list) => $list->total() === 1 && (int)$list->first()->id === $qa);
        $this->get('/admin/de-thi/form')->assertOk()->assertViewHas('questions', fn ($list) => $list->count() === 1 && (int)$list->first()->id === $qa);
        $this->get('/admin/luot-thi')->assertOk()->assertViewHas('attempts', fn ($list) => $list->total() === 1 && (int)$list->first()->id === $la)
            ->assertViewHas('users', fn ($list) => $list->count() === 1 && (int)$list->first()->id === $sa->id);
        $this->get("/admin/luot-thi/$la")->assertOk();

        $this->get("/admin/de-thi/form/$eb")->assertNotFound();
        $this->post("/admin/de-thi/$eb", [])->assertNotFound();
        $this->post("/admin/de-thi/$eb/trang-thai")->assertNotFound();
        $this->delete("/admin/de-thi/$eb")->assertNotFound();
        $this->get("/admin/cau-hoi/form/$qb")->assertNotFound();
        $this->post("/admin/cau-hoi/$qb", [])->assertNotFound();
        $this->delete("/admin/cau-hoi/$qb")->assertNotFound();
        $this->get("/admin/luot-thi/$lb")->assertNotFound();
        $this->post("/admin/luot-thi/$lb/gia-han", ['gia_han_phut' => 10])->assertNotFound();
        $this->post('/admin/mon-hoc', ['ten_mon' => 'Không được thêm'])->assertForbidden();

        $this->assertDatabaseHas('de_thi', ['id' => $eb, 'giao_vien_id' => $b->id, 'trang_thai' => 'cong_khai']);
        $this->assertDatabaseHas('cau_hoi', ['id' => $qb, 'giao_vien_id' => $b->id]);
        $this->assertDatabaseHas('luot_thi', ['id' => $lb, 'gia_han_phut' => 0]);

        $this->actingAs($this->account('admin', 'Quản trị'))->get('/admin/de-thi')->assertOk()
            ->assertViewHas('exams', fn ($list) => $list->total() === 2);
        $this->get("/admin/de-thi/form/$eb")->assertOk();
        $this->get("/admin/luot-thi/$lb")->assertOk();
    }

    public function test_new_records_belong_to_logged_in_teacher_and_foreign_questions_are_rejected(): void
    {
        $topic = $this->topic();
        $a = $this->account('giao_vien', 'Giáo viên A');
        $b = $this->account('giao_vien', 'Giáo viên B');
        $qb = $this->question($b, $topic, 'Câu của B');

        $this->actingAs($a)->post('/admin/cau-hoi', [
            'chu_de_id' => $topic, 'noi_dung' => 'Câu mới A', 'muc_do' => 'de',
            'answers' => ['A', 'B', 'C', 'D'], 'correct' => 0, 'giao_vien_id' => $b->id,
        ])->assertRedirect(route('admin.questions'));
        $qa = (int) DB::table('cau_hoi')->where('noi_dung', 'Câu mới A')->value('id');
        $this->assertDatabaseHas('cau_hoi', ['id' => $qa, 'giao_vien_id' => $a->id]);

        $payload = ['tieu_de' => 'Đề mới A', 'chu_de_id' => $topic, 'thoi_gian_phut' => 20,
            'trang_thai' => 'nhap', 'hien_dap_an' => 1, 'giao_vien_id' => $b->id];
        $this->postJson('/admin/de-thi', $payload + ['questions' => [$qb], 'points' => [$qb => 1]])->assertUnprocessable();
        $this->assertDatabaseCount('de_thi', 0);

        $this->post('/admin/de-thi', $payload + ['questions' => [$qa], 'points' => [$qa => 1]])
            ->assertRedirect(route('admin.exams'));
        $this->assertDatabaseHas('de_thi', ['tieu_de' => 'Đề mới A', 'giao_vien_id' => $a->id]);
        $this->assertDatabaseMissing('de_thi_cau_hoi', ['cau_hoi_id' => $qb]);
    }

    public function test_public_exam_cards_and_details_show_teacher_name_and_support_search(): void
    {
        $topic = $this->topic();
        $a = $this->account('giao_vien', 'Nguyễn Văn An');
        $b = $this->account('giao_vien', 'Trần Thị Bình');
        $qa = $this->question($a, $topic, 'Câu của An');
        $qb = $this->question($b, $topic, 'Câu của Bình');
        $ea = $this->exam($a, $topic, $qa, 'Đề A');
        $eb = $this->exam($b, $topic, $qb, 'Đề B');
        $legacy = DB::table('de_thi')->insertGetId([
            'chu_de_id' => $topic, 'tieu_de' => 'Đề cũ chưa có chủ',
            'thoi_gian_phut' => 15, 'trang_thai' => 'cong_khai',
        ]);

        $this->get('/')->assertOk()->assertSee('Người ra đề:')
            ->assertSee($a->ho_ten)->assertSee($b->ho_ten)->assertSee('Chưa cập nhật')
            ->assertDontSee($a->email)->assertDontSee($b->email);
        $this->get('/de-thi/'.$ea)->assertOk()->assertSee($a->ho_ten)->assertDontSee($b->ho_ten);
        $this->get('/de-thi/'.$eb)->assertOk()->assertSee($b->ho_ten)->assertDontSee($a->ho_ten);
        $this->get('/de-thi/'.$legacy)->assertOk()->assertSee('Chưa cập nhật');

        $this->get('/?'.http_build_query(['q' => $a->ho_ten]))->assertOk()
            ->assertViewHas('exams', fn ($list) => $list->total() === 1 && (int)$list->first()->id === $ea);
        // Xóa mềm không làm mất thông tin tên người sở hữu đề thi đã công khai.
        $a->delete();
        $this->get('/de-thi/'.$ea)->assertOk()->assertSee($a->ho_ten);
    }
}
