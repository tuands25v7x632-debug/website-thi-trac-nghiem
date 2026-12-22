<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ExamService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_can_be_added_to_existing_database_without_changes_or_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);

        // Mô phỏng trường hợp người dùng đã có môn học và lịch sử.
        $subjectId = DB::table('mon_hoc')->insertGetId(['ten_mon' => 'Cơ sở dữ liệu']);
        $user = User::create([
            'ho_ten' => 'Sinh viên kiểm thử',
            'email' => 'demo-test@example.test',
            'mat_khau' => Hash::make('test-password-123'),
            'vai_tro' => 'sinh_vien',
            'trang_thai' => 'hoat_dong',
        ]);
        $originalExam = (int) DB::table('de_thi')->value('id');
        $attempt = app(ExamService::class)->start($user->id, $originalExam);
        app(ExamService::class)->submit($attempt, $user->id);

        $tables = ['mon_hoc', 'chu_de', 'de_thi', 'cau_hoi', 'dap_an', 'de_thi_cau_hoi', 'nguoi_dung', 'luot_thi', 'chi_tiet_bai_lam'];
        $original = [];
        foreach ($tables as $table) {
            $original[$table] = DB::table($table)->orderBy('id')->get()->all();
        }

        $this->seed(DemoSeeder::class);

        $added = ['mon_hoc' => 5, 'chu_de' => 13, 'de_thi' => 13, 'cau_hoi' => 101, 'dap_an' => 404, 'de_thi_cau_hoi' => 101];
        foreach ($tables as $table) {
            $this->assertDatabaseCount($table, count($original[$table]) + ($added[$table] ?? 0));
            $ids = array_map(fn ($row) => $row->id, $original[$table]);
            $this->assertEquals($original[$table], DB::table($table)->whereIn('id', $ids)->orderBy('id')->get()->all());
        }

        $this->assertDatabaseHas('chu_de', ['mon_hoc_id' => $subjectId, 'ten_chu_de' => 'Truy vấn SQL']);

        // Một đề đã đóng và sửa thời lượng phải được giữ nguyên khi nạp lại.
        $demo = DB::table('de_thi')->where('tieu_de', 'Trắc nghiệm truy vấn SQL')->first();
        DB::table('de_thi')->where('id', $demo->id)->update(['trang_thai' => 'dong', 'thoi_gian_phut' => 30]);
        $this->seed(DemoSeeder::class);
        foreach ($tables as $table) {
            $this->assertDatabaseCount($table, count($original[$table]) + ($added[$table] ?? 0));
        }
        $this->assertDatabaseHas('de_thi', ['id' => $demo->id, 'trang_thai' => 'dong', 'thoi_gian_phut' => 30]);
    }

    public function test_demo_exams_are_public_and_grade_on_a_ten_point_scale(): void
    {
        $this->seed(DemoSeeder::class);
        $exams = DB::table('de_thi')->get();
        $this->assertCount(13, $exams);
        $this->assertDatabaseCount('mon_hoc', 6);
        $this->assertDatabaseCount('cau_hoi', 101);
        $this->assertDatabaseCount('dap_an', 404);

        foreach ($exams as $exam) {
            $questions = DB::table('de_thi_cau_hoi')->where('de_thi_id', $exam->id)->orderBy('thu_tu')->get();
            $this->assertSame('cong_khai', $exam->trang_thai);
            $this->assertCount($exam->thoi_gian_phut === 2 ? 5 : 8, $questions);
            $this->assertEquals(10, $questions->sum('diem'));
            foreach ($questions as $index => $question) {
                $this->assertEquals($index + 1, $question->thu_tu);
                $this->assertDatabaseHas('cau_hoi', ['id' => $question->cau_hoi_id, 'chu_de_id' => $exam->chu_de_id]);
                $this->assertSame(4, DB::table('dap_an')->where('cau_hoi_id', $question->cau_hoi_id)->count());
                $this->assertSame(1, DB::table('dap_an')->where('cau_hoi_id', $question->cau_hoi_id)->where('la_dap_an_dung', true)->count());
            }
        }

        $quick = $exams->firstWhere('thoi_gian_phut', 2);
        $this->assertNotNull($quick);
        $user = User::create([
            'ho_ten' => 'Sinh viên kiểm thử',
            'email' => 'quick@example.test',
            'mat_khau' => Hash::make('test-password-123'),
            'vai_tro' => 'sinh_vien',
            'trang_thai' => 'hoat_dong',
        ]);
        $service = app(ExamService::class);
        $attemptId = $service->start($user->id, $quick->id);
        foreach (DB::table('de_thi_cau_hoi')->where('de_thi_id', $quick->id)->get() as $question) {
            $answerId = DB::table('dap_an')->where('cau_hoi_id', $question->cau_hoi_id)->where('la_dap_an_dung', true)->value('id');
            $result = $service->save($attemptId, $user->id, [
                'cau_hoi_id' => $question->cau_hoi_id, 'dap_an_id' => $answerId,
                'version' => 0, 'token' => 'demo-'.$question->cau_hoi_id,
            ]);
            $this->assertEquals(200, $result['status']);
        }
        $service->submit($attemptId, $user->id);
        $this->assertDatabaseHas('luot_thi', ['id' => $attemptId, 'trang_thai' => 'da_nop', 'tong_diem' => 10]);
        $this->get('/')->assertOk()->assertSee('Danh sách đề thi');
    }

    public function test_legacy_demo_labels_are_removed_without_recreating_exams_or_attempts(): void
    {
        $this->seed(DemoSeeder::class);

        $tables = ['mon_hoc', 'chu_de', 'de_thi', 'cau_hoi', 'dap_an', 'de_thi_cau_hoi'];
        // Mô phỏng tên từ phiên bản trước, không thay đổi nội dung.
        foreach (DB::table('chu_de')->get() as $row) {
            DB::table('chu_de')->where('id', $row->id)->update(['ten_chu_de' => '[Demo] '.$row->ten_chu_de]);
        }
        foreach (DB::table('de_thi')->get() as $row) {
            DB::table('de_thi')->where('id', $row->id)->update(['tieu_de' => '[Demo] '.$row->tieu_de]);
        }

        $exam = DB::table('de_thi')->where('thoi_gian_phut', 2)->first();
        $user = User::create([
            'ho_ten' => 'Sinh viên kiểm thử',
            'email' => 'legacy@example.test',
            'mat_khau' => Hash::make('test-password-123'),
            'vai_tro' => 'sinh_vien',
            'trang_thai' => 'hoat_dong',
        ]);
        $service = app(ExamService::class);
        $attemptId = $service->start($user->id, $exam->id);
        $service->submit($attemptId, $user->id);
        DB::table('de_thi')->where('id', $exam->id)->update(['trang_thai' => 'dong']);
        $tables = array_merge($tables, ['nguoi_dung', 'luot_thi', 'chi_tiet_bai_lam']);

        $expected = [];
        foreach ($tables as $table) {
            $expected[$table] = DB::table($table)->orderBy('id')->get()->all();
            foreach ($expected[$table] as $row) {
                if ($table === 'chu_de') {
                    $row->ten_chu_de = substr($row->ten_chu_de, 7);
                } elseif ($table === 'de_thi') {
                    $row->tieu_de = substr($row->tieu_de, 7);
                }
            }
        }

        $this->seed(DemoSeeder::class);
        foreach ($tables as $table) {
            $this->assertEquals($expected[$table], DB::table($table)->orderBy('id')->get()->all());
        }
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('de_thi', 13);
        $this->assertDatabaseCount('cau_hoi', 101);
        $this->assertDatabaseCount('luot_thi', 1);
        $this->assertSame(0, DB::table('de_thi')->where('tieu_de', 'like', '[Demo]%')->count());
        $this->assertSame(0, DB::table('chu_de')->where('ten_chu_de', 'like', '[Demo]%')->count());
    }
}
