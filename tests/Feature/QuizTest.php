<?php
namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use App\Services\ExamService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class QuizTest extends TestCase {
 use RefreshDatabase;
 private function user(string $role='sinh_vien'):User{
  return User::create(['ho_ten'=>'Kiểm thử','email'=>uniqid('test').'@example.test','mat_khau'=>Hash::make('password123'),'vai_tro'=>$role,'trang_thai'=>'hoat_dong']);
 }
 private function exam():int{$this->seed(DatabaseSeeder::class);return (int)DB::table('de_thi')->value('id');}
 private function start(User $u,int $exam):int{return app(ExamService::class)->start($u->id,$exam);}
 private function question(int $exam):int{return (int)DB::table('de_thi_cau_hoi')->where('de_thi_id',$exam)->orderBy('thu_tu')->value('cau_hoi_id');}
 private function correct(int $q):int{return (int)DB::table('dap_an')->where('cau_hoi_id',$q)->where('la_dap_an_dung',true)->value('id');}
 private function payload(int $q,?int $a,int $v=0,string $token='token-1'):array{return ['cau_hoi_id'=>$q,'dap_an_id'=>$a,'version'=>$v,'token'=>$token];}
 public function test_home_and_login_pages_render():void{
  $this->exam();$this->get('/')->assertOk()->assertSee('Danh sách đề thi');$this->get('/dang-nhap')->assertOk();$this->get('/dang-ky')->assertOk();
 }
 public function test_registration_hashes_password_and_assigns_student():void{
  $this->post('/dang-ky',['ho_ten'=>'Người học','email'=>'student@example.test','password'=>'pass123456','password_confirmation'=>'pass123456','vai_tro'=>'admin'])->assertRedirect('/');
  $u=User::where('email','student@example.test')->first();$this->assertSame('sinh_vien',$u->vai_tro);$this->assertTrue(Hash::check('pass123456',$u->mat_khau));
 }
 public function test_login_works_with_custom_password_column():void{
  $u=$this->user();$this->post('/dang-nhap',['email'=>$u->email,'password'=>'password123'])->assertRedirect('/');$this->assertAuthenticatedAs($u);
 }
 public function test_teacher_can_manage_but_cannot_change_users():void{
  $teacher=$this->user('giao_vien');$student=$this->user();
  $this->actingAs($teacher)->get('/admin')->assertOk();
  $this->actingAs($teacher)->get('/admin/tai-khoan')->assertForbidden();
  $this->actingAs($teacher)->post('/admin/tai-khoan/'.$student->id,['vai_tro'=>'admin','trang_thai'=>'hoat_dong'])->assertForbidden();
  $this->actingAs($student)->get('/admin')->assertForbidden();
 }
 public function test_locked_account_cannot_access_existing_session():void{
  $u=$this->user();$u->update(['trang_thai'=>'khoa']);$this->actingAs($u)->get('/lich-su')->assertRedirect('/dang-nhap');
 }
 public function test_start_resume_and_grade():void{
  $e=$this->exam();$u=$this->user();$a=$this->start($u,$e);
  $this->assertSame($a,$this->start($u,$e));$this->assertDatabaseCount('luot_thi',1);
  $q=$this->question($e);$d=$this->correct($q);
  $this->actingAs($u)->get("/luot-thi/$a")->assertOk()->assertDontSee('la_dap_an_dung');
  $this->postJson("/luot-thi/$a/dap-an",$this->payload($q,$d))->assertOk()->assertJsonPath('version',1);
  $this->postJson("/luot-thi/$a/dap-an",$this->payload($q,$d))->assertOk()->assertJsonPath('version',1);
  $this->postJson("/luot-thi/$a/nop-bai")->assertOk();
  $this->postJson("/luot-thi/$a/nop-bai")->assertOk();
  $result=DB::table('luot_thi')->find($a);$this->assertSame('da_nop',$result->trang_thai);$this->assertEquals(1,(float)$result->tong_diem);
  $this->get("/luot-thi/$a/ket-qua")->assertOk();
 }
 public function test_saved_answer_survives_disconnect_and_reload():void{
  $e=$this->exam();$u=$this->user();$a=$this->start($u,$e);$q=$this->question($e);$d=$this->correct($q);$original=DB::table('luot_thi')->find($a)->han_nop_luc;
  $this->actingAs($u)->postJson("/luot-thi/$a/dap-an",$this->payload($q,$d))->assertOk();
  $this->postJson("/luot-thi/$a/ket-noi-lai")->assertOk()->assertJsonPath('closed',false);
  $this->get("/luot-thi/$a")->assertOk()->assertSee('data-answer="'.$d.'"',false);
  $row=DB::table('luot_thi')->find($a);$this->assertSame($original,$row->han_nop_luc);$this->assertEquals(1,$row->so_lan_mat_ket_noi);
 }
 public function test_invalid_answer_and_other_user_are_rejected():void{
  $e=$this->exam();$u=$this->user();$other=$this->user();$a=$this->start($u,$e);$q=$this->question($e);
  $invalid=(int)DB::table('dap_an')->where('cau_hoi_id','<>',$q)->value('id');
  $this->actingAs($u)->postJson("/luot-thi/$a/dap-an",$this->payload($q,$invalid))->assertUnprocessable();
  $this->actingAs($other)->postJson("/luot-thi/$a/dap-an",$this->payload($q,$this->correct($q)))->assertNotFound();
  $this->get("/luot-thi/$a")->assertNotFound();
 }
 public function test_revision_conflict_does_not_overwrite_newer_answer():void{
  $e=$this->exam();$u=$this->user();$a=$this->start($u,$e);$q=$this->question($e);$d=$this->correct($q);
  $this->actingAs($u)->postJson("/luot-thi/$a/dap-an",$this->payload($q,$d))->assertOk();
  $this->postJson("/luot-thi/$a/dap-an",$this->payload($q,null,0,'other'))->assertConflict()->assertJsonPath('conflict',true);
  $this->assertDatabaseHas('chi_tiet_bai_lam',['luot_thi_id'=>$a,'cau_hoi_id'=>$q,'dap_an_id'=>$d]);
 }
 public function test_expired_attempt_rejects_late_answer_and_grades_existing():void{
  $e=$this->exam();$u=$this->user();$a=$this->start($u,$e);$q=$this->question($e);$d=$this->correct($q);
  $this->actingAs($u)->postJson("/luot-thi/$a/dap-an",$this->payload($q,$d))->assertOk();
  DB::table('luot_thi')->where('id',$a)->update(['han_nop_luc'=>now()->subSecond()]);
  $this->postJson("/luot-thi/$a/dap-an",$this->payload($q,null,1,'late'))->assertConflict()->assertJsonPath('closed',true);
  $this->assertDatabaseHas('luot_thi',['id'=>$a,'trang_thai'=>'het_gio','tong_diem'=>1]);
 }
 public function test_teacher_extension_is_respected_by_server_and_scheduler():void{
  $e=$this->exam();$u=$this->user();$teacher=$this->user('giao_vien');
  DB::table('de_thi')->where('id',$e)->update(['giao_vien_id'=>$teacher->id]);
  DB::table('cau_hoi')->whereIn('id',DB::table('de_thi_cau_hoi')->where('de_thi_id',$e)->select('cau_hoi_id'))->update(['giao_vien_id'=>$teacher->id]);
  $a=$this->start($u,$e);
  $this->actingAs($this->user('giao_vien'))->post("/admin/luot-thi/$a/gia-han",['gia_han_phut'=>10])->assertNotFound();
  $this->actingAs($teacher)->post("/admin/luot-thi/$a/gia-han",['gia_han_phut'=>10])->assertRedirect();
  DB::table('luot_thi')->where('id',$a)->update(['han_nop_luc'=>now()->subMinute()]);
  $this->assertSame(0,app(ExamService::class)->expireDue());
  $this->actingAs($u)->postJson("/luot-thi/$a/heartbeat")->assertOk()->assertJsonPath('closed',false);
  DB::table('luot_thi')->where('id',$a)->update(['han_nop_luc'=>now()->subMinutes(11)]);
  $this->assertSame(1,app(ExamService::class)->expireDue());
  $this->assertDatabaseHas('luot_thi',['id'=>$a,'trang_thai'=>'het_gio']);
 }
 public function test_exam_with_attempt_cannot_be_deleted():void{
  $e=$this->exam();$a=$this->start($this->user(),$e);
  $this->actingAs($this->user('admin'))->delete("/admin/de-thi/$e")->assertSessionHasErrors('form');
  $this->assertDatabaseHas('luot_thi',['id'=>$a]);
 }
 public function test_admin_can_confirm_and_soft_delete_an_unused_account():void{
  $admin=$this->user('admin');$target=$this->user('giao_vien');
  $list=route('admin.users',['q'=>$target->email]);
  $this->actingAs($admin)->get($list)->assertOk()
   ->assertSee('data-confirm="Xóa tài khoản',false)
   ->assertSee('name="_method" value="DELETE"',false)
   ->assertSee('form="update-user-'.$target->id.'"',false);
  $this->from($list)->post(route('admin.user.delete',$target->id),['_method'=>'DELETE'])
   ->assertRedirect($list)->assertSessionHas('success');
  $this->assertSoftDeleted($target);
  $this->assertDatabaseHas('nguoi_dung',['id'=>$admin->id]);
  $this->delete(route('admin.user.delete',$target->id))->assertNotFound();
 }
 public function test_admin_cannot_delete_self_and_non_admins_cannot_delete_users():void{
  $admin=$this->user('admin');$student=$this->user();$teacher=$this->user('giao_vien');
  $url=route('admin.user.delete',$student->id);
  $this->delete($url)->assertRedirect(route('login'));
  $this->actingAs($teacher)->delete($url)->assertForbidden();
  $this->actingAs($student)->delete(route('admin.user.delete',$teacher->id))->assertForbidden();
  $this->actingAs($admin)->get('/admin/tai-khoan')
   ->assertDontSee('action="'.route('admin.user.delete',$admin->id).'"',false);
  $this->delete(route('admin.user.delete',$admin->id))->assertSessionHasErrors('form');
  $this->assertSame(3,User::count());
 }
 public function test_soft_delete_retains_scores_history_and_email_until_restored():void{
  $admin=$this->user('admin');$student=$this->user();
  $attempt=$this->start($student,$this->exam());
  $service=app(ExamService::class);
  $q=$this->question(DB::table('luot_thi')->find($attempt)->de_thi_id);
  $answer=$this->correct($q);
  $service->save($attempt,$student->id,$this->payload($q,$answer));
  $service->submit($attempt,$student->id);
  $this->actingAs($admin)->delete(route('admin.user.delete',$student->id))->assertSessionHas('success');
  $this->assertSoftDeleted($student);
  $this->assertNull(User::find($student->id));
  $this->assertDatabaseHas('luot_thi',['id'=>$attempt,'trang_thai'=>'da_nop','tong_diem'=>1]);
  $this->assertDatabaseHas('chi_tiet_bai_lam',['luot_thi_id'=>$attempt,'cau_hoi_id'=>$q,'dap_an_id'=>$answer,'diem_dat_duoc'=>1]);
  $this->get('/admin/tai-khoan')->assertOk()->assertDontSee($student->email);
  $this->get('/admin')->assertOk()->assertViewHas('stats',fn($stats)=>$stats['users']===0);
  $this->get('/admin/luot-thi?user='.$student->id)->assertOk()->assertSee($student->email)
    ->assertViewHas('summary',fn($s)=>$s['completed']==1 && $s['avg']==1);
  $this->get('/admin/luot-thi/'.$attempt)->assertOk();
  $restore=route('admin.user.restore',$student->id);
  $this->get(route('admin.users',['deleted'=>1,'q'=>$student->email]))->assertOk()
    ->assertSee($student->email)->assertSee($restore,false)->assertDontSee('value="DELETE"',false);
  $this->post(route('admin.user.update',$student->id),['vai_tro'=>'admin','trang_thai'=>'hoat_dong'])->assertNotFound();
  $this->post('/dang-xuat');
  $creds=['email'=>$student->email,'password'=>'password123'];
  $this->post('/dang-nhap',$creds)->assertSessionHasErrors('email');
  $this->assertGuest();
  $this->post('/dang-ky',$creds+['ho_ten'=>'Khác','password_confirmation'=>'password123'])->assertSessionHasErrors('email');
  $this->actingAs($this->user('giao_vien'))->post($restore)->assertForbidden();
  $this->actingAs($admin)->post($restore)->assertSessionHas('success');
  $this->post($restore)->assertNotFound();
  $this->assertNotSoftDeleted($student);
  $this->post('/dang-xuat');
  $this->actingAs(User::findOrFail($student->id))->withSession(['phien_dang_nhap'=>0])
    ->get('/lich-su')->assertRedirect(route('login'));
  $this->assertGuest();
  $this->post('/dang-nhap',$creds)->assertRedirect('/');
  $this->get('/lich-su')->assertOk()->assertViewHas('attempts',fn($list)=>$list->first()->id==$attempt);
  $this->get("/luot-thi/$attempt/ket-qua")->assertOk();
 }
 public function test_soft_delete_does_not_discard_an_open_attempt():void{
  $student=$this->user();$exam=$this->exam();$attempt=$this->start($student,$exam);
  $this->actingAs($this->user('admin'))->get('/admin/tai-khoan')
    ->assertSee('Đang thi')->assertSee('value="DELETE"',false);
  $this->delete(route('admin.user.delete',$student->id))->assertSessionHas('success');
  $this->assertSoftDeleted($student);
  $this->assertDatabaseHas('luot_thi',['id'=>$attempt,'trang_thai'=>'dang_lam']);
  $this->assertDatabaseHas('chi_tiet_bai_lam',['luot_thi_id'=>$attempt]);
  DB::table('luot_thi')->where('id',$attempt)->update(['han_nop_luc'=>now()->subMinute()]);
  $this->assertSame(1,app(ExamService::class)->expireDue());
  $this->assertDatabaseHas('luot_thi',['id'=>$attempt,'trang_thai'=>'het_gio']);
 }
 public function test_restore_keeps_a_locked_teacher_locked():void{
  $teacher=$this->user('giao_vien');$teacher->update(['trang_thai'=>'khoa']);
  $this->actingAs($this->user('admin'))->delete(route('admin.user.delete',$teacher->id))->assertSessionHas('success');
  $this->post(route('admin.user.restore',$teacher->id))->assertSessionHas('success');
  $this->assertDatabaseHas('nguoi_dung',['id'=>$teacher->id,'vai_tro'=>'giao_vien','deleted_at'=>null,'trang_thai'=>'khoa']);
 }
 public function test_admin_views_render():void{
  $e=$this->exam();$this->actingAs($this->user('admin'));
  foreach(['/admin','/admin/mon-chu-de','/admin/cau-hoi','/admin/cau-hoi/form','/admin/de-thi','/admin/de-thi/form','/admin/tai-khoan','/admin/luot-thi'] as $url)$this->get($url)->assertOk();
 }
}
