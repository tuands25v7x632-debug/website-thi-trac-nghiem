<?php
namespace App\Http\Controllers;
use App\Services\ExamService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
class AdminController {
 private function fail(string $message):never{throw ValidationException::withMessages(['form'=>$message]);}

 // Quyền sở hữu được xác định từ tài khoản đăng nhập, không lấy từ form.
 private function manager():User{
  $user=auth()->user();
  abort_unless($user instanceof User && $user->canManage() && $user->trang_thai==='hoat_dong' && !$user->trashed(),403);
  return $user;
 }
 private function ownedQuery($query,string $column='giao_vien_id'){
  $user=$this->manager();
  if(!$user->isAdmin())$query->where($column,$user->id);
  return $query;
 }
 private function attemptQuery(){
  return $this->ownedQuery(DB::table('luot_thi as l')->join('de_thi as d','d.id','=','l.de_thi_id'),'d.giao_vien_id');
 }
 private function requireAdmin():void{
  abort_unless($this->manager()->isAdmin(),403);
 }
 public function dashboard(ExamService $service){
  $manager=$this->manager();
  $service->expireDue();
  $students=User::where('vai_tro','sinh_vien');
  if(!$manager->isAdmin())$students->whereIn('id',$this->attemptQuery()->select('l.nguoi_dung_id'));
  $stats=[
   'users'=>$students->count(),
   'exams'=>$this->ownedQuery(DB::table('de_thi'))->count(),
   'attempts'=>$this->attemptQuery()->count(),
   'questions'=>$this->ownedQuery(DB::table('cau_hoi'))->count()
  ];
  $recent=$this->attemptQuery()->join('nguoi_dung as u','u.id','=','l.nguoi_dung_id')->select('l.*','u.ho_ten','d.tieu_de')->orderByDesc('l.id')->limit(8)->get();
  $byExam=$this->ownedQuery(DB::table('de_thi as d'),'d.giao_vien_id')->leftJoin('luot_thi as l',function($j){$j->on('l.de_thi_id','=','d.id')->where('l.trang_thai','<>','dang_lam');})->groupBy('d.id','d.tieu_de')->select('d.id','d.tieu_de')->selectRaw('COUNT(l.id) AS total, AVG(l.tong_diem) AS avg_score')->orderByDesc('total')->limit(8)->get();
  return view('admin.dashboard',compact('stats','recent','byExam'));
 }
 public function subjects(Request $r){
  $this->manager();
  $subjects=DB::table('mon_hoc')->orderBy('ten_mon')->get();
  $topics=DB::table('chu_de as c')->join('mon_hoc as m','m.id','=','c.mon_hoc_id')->select('c.*','m.ten_mon')->orderBy('m.ten_mon')->orderBy('c.ten_chu_de')->get();
  return view('admin.subjects',compact('subjects','topics'));
 }
 public function saveSubject(Request $r,?int $id=null){
  $this->requireAdmin();
  if($id)abort_unless(DB::table('mon_hoc')->where('id',$id)->exists(),404);
  $data=$r->validate(['ten_mon'=>['required','string','max:100',Rule::unique('mon_hoc','ten_mon')->ignore($id)]]);
  if($id)DB::table('mon_hoc')->where('id',$id)->update($data);else DB::table('mon_hoc')->insert($data);
  return back()->with('success','Đã lưu môn học.');
 }
 public function deleteSubject(int $id){
  $this->requireAdmin();
  if(DB::table('chu_de')->where('mon_hoc_id',$id)->exists())$this->fail('Môn học đang có chủ đề, không thể xóa.');
  DB::table('mon_hoc')->where('id',$id)->delete();return back()->with('success','Đã xóa môn học.');
 }
 public function saveTopic(Request $r,?int $id=null){
  $this->requireAdmin();
  if($id)abort_unless(DB::table('chu_de')->where('id',$id)->exists(),404);
  $data=$r->validate(['mon_hoc_id'=>'required|integer|exists:mon_hoc,id','ten_chu_de'=>['required','string','max:150',Rule::unique('chu_de','ten_chu_de')->where('mon_hoc_id',$r->input('mon_hoc_id'))->ignore($id)]]);
  // Bảo toàn cách phân loại dữ liệu đã có câu hỏi/đề thi.
  if($id){
   $old=DB::table('chu_de')->find($id);
   if((int)$old->mon_hoc_id!==(int)$data['mon_hoc_id'] && (DB::table('cau_hoi')->where('chu_de_id',$id)->exists()||DB::table('de_thi')->where('chu_de_id',$id)->exists()))$this->fail('Chủ đề đã có dữ liệu, không đổi môn học.');
   DB::table('chu_de')->where('id',$id)->update($data);
  }else DB::table('chu_de')->insert($data);
  return back()->with('success','Đã lưu chủ đề.');
 }
 public function deleteTopic(int $id){
  $this->requireAdmin();
  if(DB::table('cau_hoi')->where('chu_de_id',$id)->exists()||DB::table('de_thi')->where('chu_de_id',$id)->exists())$this->fail('Chủ đề đang được sử dụng.');
  DB::table('chu_de')->where('id',$id)->delete();return back()->with('success','Đã xóa chủ đề.');
 }
 public function questions(Request $r){
  $filter=$r->validate(['q'=>'nullable|string|max:100','topic'=>'nullable|integer']);
  $query=$this->ownedQuery(DB::table('cau_hoi as q'),'q.giao_vien_id')->join('chu_de as c','c.id','=','q.chu_de_id')->select('q.*','c.ten_chu_de');
  if(!empty($filter['q']))$query->where('q.noi_dung','like','%'.$filter['q'].'%');
  if(!empty($filter['topic']))$query->where('q.chu_de_id',$filter['topic']);
  $questions=$query->orderByDesc('q.id')->paginate(15)->withQueryString();
  $topics=DB::table('chu_de')->orderBy('ten_chu_de')->get();
  return view('admin.questions',compact('questions','topics'));
 }
 public function questionForm(?int $id=null){
  $query=$this->ownedQuery(DB::table('cau_hoi'));
  $question=$id?$query->where('id',$id)->first():null;if($id)abort_if(!$question,404);
  $answers=$id?DB::table('dap_an')->where('cau_hoi_id',$id)->orderBy('id')->get():collect();
  $topics=DB::table('chu_de')->orderBy('ten_chu_de')->get();
  $locked=$id&&DB::table('de_thi_cau_hoi')->where('cau_hoi_id',$id)->exists();
  return view('admin.question-form',compact('question','answers','topics','locked'));
 }
 public function saveQuestion(Request $r,?int $id=null){
  $manager=$this->manager();
  if($id)abort_unless($this->ownedQuery(DB::table('cau_hoi'))->where('id',$id)->exists(),404);
  $data=$r->validate(['chu_de_id'=>'required|integer|exists:chu_de,id','noi_dung'=>'required|string|max:5000','muc_do'=>'required|in:de,trung_binh,kho','answers'=>'required|array|size:4','answers.*'=>'required|string|max:2000|distinct','correct'=>'required|integer|between:0,3']);
  if(array_keys($data['answers'])!==[0,1,2,3])$this->fail('Cần đúng bốn đáp án.');
  DB::transaction(function()use($data,$id,$manager){
   $q=['chu_de_id'=>$data['chu_de_id'],'noi_dung'=>$data['noi_dung'],'muc_do'=>$data['muc_do']];
   if($id){
    abort_if(!$this->ownedQuery(DB::table('cau_hoi'))->where('id',$id)->lockForUpdate()->first(),404);
    if(DB::table('de_thi_cau_hoi')->where('cau_hoi_id',$id)->exists())$this->fail('Câu hỏi đã nằm trong đề. Hãy tạo câu hỏi mới để bảo toàn nội dung đề.');
    $this->ownedQuery(DB::table('cau_hoi'))->where('id',$id)->update($q);
    DB::table('dap_an')->where('cau_hoi_id',$id)->delete();$qid=$id;
   }else{
    $q['giao_vien_id']=(int)$manager->id;
    $qid=DB::table('cau_hoi')->insertGetId($q);
   }
   foreach($data['answers'] as $i=>$answer)DB::table('dap_an')->insert(['cau_hoi_id'=>$qid,'noi_dung'=>$answer,'la_dap_an_dung'=>$i===(int)$data['correct']]);
  },3);
  return redirect()->route('admin.questions')->with('success','Đã lưu câu hỏi.');
 }
 public function deleteQuestion(int $id){
  DB::transaction(function()use($id){
   abort_if(!$this->ownedQuery(DB::table('cau_hoi'))->where('id',$id)->lockForUpdate()->first(),404);
   if(DB::table('de_thi_cau_hoi')->where('cau_hoi_id',$id)->exists())$this->fail('Câu hỏi đang được sử dụng trong đề thi.');
   $this->ownedQuery(DB::table('cau_hoi'))->where('id',$id)->delete();
  },3);return back()->with('success','Đã xóa câu hỏi.');
 }
 public function exams(){
  $exams=$this->ownedQuery(DB::table('de_thi as d'),'d.giao_vien_id')->join('chu_de as c','c.id','=','d.chu_de_id')->select('d.*','c.ten_chu_de')->selectSub(DB::table('de_thi_cau_hoi')->selectRaw('COUNT(*)')->whereColumn('de_thi_id','d.id'),'so_cau')->selectSub(DB::table('luot_thi')->selectRaw('COUNT(*)')->whereColumn('de_thi_id','d.id'),'luot')->orderByDesc('d.id')->paginate(15);
  return view('admin.exams',compact('exams'));
 }
 public function examForm(?int $id=null){
  $query=$this->ownedQuery(DB::table('de_thi'));
  $exam=$id?$query->where('id',$id)->first():null;if($id)abort_if(!$exam,404);
  $selected=collect();
  if($exam){
   $selected=$this->ownedQuery(DB::table('de_thi_cau_hoi as dc')->join('cau_hoi as q','q.id','=','dc.cau_hoi_id'),'q.giao_vien_id')
    ->where('dc.de_thi_id',$id)->select('dc.*')->orderBy('dc.thu_tu')->get()->keyBy('cau_hoi_id');
  }
  $questionsQuery=$this->ownedQuery(DB::table('cau_hoi as q'),'q.giao_vien_id')->join('chu_de as c','c.id','=','q.chu_de_id')->select('q.*','c.ten_chu_de');
  // Một đề thi chỉ được chứa câu hỏi cùng chủ sở hữu, kể cả khi Admin chỉnh sửa.
  if($exam)$questionsQuery->where('q.giao_vien_id',$exam->giao_vien_id);
  else $questionsQuery->whereNotNull('q.giao_vien_id');
  $questions=$questionsQuery->orderBy('q.id')->get();
  $topics=DB::table('chu_de')->orderBy('ten_chu_de')->get();$locked=$id&&DB::table('luot_thi')->where('de_thi_id',$id)->exists();
  return view('admin.exam-form',compact('exam','selected','questions','topics','locked'));
 }
 public function saveExam(Request $r,?int $id=null){
  $manager=$this->manager();
  if($id)abort_unless($this->ownedQuery(DB::table('de_thi'))->where('id',$id)->exists(),404);
  $data=$r->validate(['tieu_de'=>'required|string|max:200','chu_de_id'=>'required|integer|exists:chu_de,id','huong_dan'=>'nullable|string|max:5000','thoi_gian_phut'=>'required|integer|between:1,300','trang_thai'=>'required|in:nhap,cong_khai,dong','hien_dap_an'=>'required|boolean','questions'=>'required|array|min:1|max:200','questions.*'=>'required|integer|distinct','points'=>'required|array','points.*'=>'numeric|min:0.01|max:999.99|decimal:0,2']);
  DB::transaction(function()use($data,$id,$manager){
   $existing=null;
   if($id){
    $existing=$this->ownedQuery(DB::table('de_thi'))->where('id',$id)->lockForUpdate()->first();
    abort_if(!$existing,404);
    if(DB::table('luot_thi')->where('de_thi_id',$id)->exists())$this->fail('Đề đã có lượt thi. Chỉ được ẩn/hiện; tạo đề mới để chỉnh sửa.');
   }
   $ids=array_map('intval',array_values($data['questions']));
   $questions=$this->ownedQuery(DB::table('cau_hoi'))->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
   if($questions->count()!==count($ids))$this->fail('Câu hỏi không tồn tại hoặc bạn không có quyền sử dụng.');
   // Giáo viên luôn sở hữu đề do mình tạo. Admin tạo đề từ ngân hàng của một chủ sở hữu
   // sẽ gán đề cho đúng người đó; không trộn câu hỏi từ nhiều chủ sở hữu.
   $ownerId=$existing?(int)$existing->giao_vien_id:($manager->isAdmin()?(int)$questions->first()->giao_vien_id:(int)$manager->id);
   if($ownerId<1)$this->fail('Cần gán chủ sở hữu cho đề thi và câu hỏi trước khi tiếp tục.');
   foreach($questions as $q){
    if((int)$q->giao_vien_id!==$ownerId)$this->fail('Tất cả câu hỏi phải thuộc cùng chủ sở hữu của đề thi.');
    if((int)$q->chu_de_id!==(int)$data['chu_de_id'])$this->fail('Mỗi câu phải cùng chủ đề của đề thi.');
    if(DB::table('dap_an')->where('cau_hoi_id',$q->id)->where('la_dap_an_dung',true)->count()!==1)$this->fail('Câu hỏi chưa có đúng một đáp án đúng.');
    if(!isset($data['points'][$q->id]))$this->fail('Cần nhập điểm cho mỗi câu.');
   }
   if(array_sum(array_map(fn($qid)=>(float)$data['points'][$qid],$ids))>999.99)$this->fail('Tổng điểm không được vượt 999,99 theo kiểu DECIMAL(5,2).');
   $record=array_intersect_key($data,array_flip(['tieu_de','chu_de_id','huong_dan','thoi_gian_phut','trang_thai','hien_dap_an']));
   if($id){$this->ownedQuery(DB::table('de_thi'))->where('id',$id)->update($record);DB::table('de_thi_cau_hoi')->where('de_thi_id',$id)->delete();$exam=$id;}
   else{
    $record['giao_vien_id']=$ownerId;
    $exam=DB::table('de_thi')->insertGetId($record);
   }
   foreach($ids as $i=>$qid)DB::table('de_thi_cau_hoi')->insert(['de_thi_id'=>$exam,'cau_hoi_id'=>$qid,'diem'=>$data['points'][$qid],'thu_tu'=>$i+1]);
  },3);return redirect()->route('admin.exams')->with('success','Đã lưu đề thi.');
 }
 public function toggleExam(int $id){
  DB::transaction(function()use($id){
   $exam=$this->ownedQuery(DB::table('de_thi'))->where('id',$id)->lockForUpdate()->first();abort_if(!$exam,404);
   if($exam->trang_thai!=='cong_khai'&&!DB::table('de_thi_cau_hoi')->where('de_thi_id',$id)->exists())$this->fail('Đề chưa có câu hỏi.');
   if($exam->trang_thai!=='cong_khai'){
    if(!$exam->giao_vien_id || DB::table('de_thi_cau_hoi as dc')->join('cau_hoi as q','q.id','=','dc.cau_hoi_id')->where('dc.de_thi_id',$id)->where(function($query)use($exam){
     $query->whereNull('q.giao_vien_id')->orWhere('q.giao_vien_id','<>',$exam->giao_vien_id);
    })->exists())$this->fail('Đề có câu hỏi chưa được gán đúng chủ sở hữu.');
   }
   $this->ownedQuery(DB::table('de_thi'))->where('id',$id)->update(['trang_thai'=>$exam->trang_thai==='cong_khai'?'dong':'cong_khai']);
  },3);return back()->with('success','Đã đổi trạng thái đề thi.');
 }
 public function deleteExam(int $id){
  DB::transaction(function()use($id){
   abort_if(!$this->ownedQuery(DB::table('de_thi'))->where('id',$id)->lockForUpdate()->first(),404);
   if(DB::table('luot_thi')->where('de_thi_id',$id)->exists())$this->fail('Đề đã có lượt thi, chỉ được ẩn.');
   $this->ownedQuery(DB::table('de_thi'))->where('id',$id)->delete();
  },3);return back()->with('success','Đã xóa đề thi.');
 }
 public function users(Request $r){
  abort_unless($r->user()->isAdmin(),403);
  $f=$r->validate(['q'=>'nullable|string|max:100','deleted'=>'sometimes|boolean']);
  $deleted=$r->boolean('deleted');
  $q=User::query()->select('id','ho_ten','email','vai_tro','trang_thai','deleted_at');
  if($deleted){
   $q->onlyTrashed();
  }else{
   $q->selectSub(DB::table('luot_thi')->selectRaw('1')->whereColumn('nguoi_dung_id','nguoi_dung.id')
    ->where('trang_thai','dang_lam')->limit(1),'dang_thi');
  }
  if(!empty($f['q']))$q->where(function($x)use($f){$x->where('ho_ten','like','%'.$f['q'].'%')->orWhere('email','like','%'.$f['q'].'%');});
  $users=$q->orderByDesc('id')->paginate(15)->withQueryString();
  if($users->currentPage()>$users->lastPage()){
   $r->session()->keep('success');
   return redirect()->to($users->url($users->lastPage()));
  }
  return view('admin.users',compact('users','deleted'));
 }
 public function updateUser(Request $r,int $id){
  abort_unless($r->user()->isAdmin(),403);
  $data=$r->validate(['vai_tro'=>'required|in:sinh_vien,giao_vien,admin','trang_thai'=>'required|in:hoat_dong,khoa']);
  if($id===(int)$r->user()->id)$this->fail('Không thay đổi quyền hoặc khóa tài khoản đang đăng nhập.');
  $target=User::findOrFail($id);
  User::whereKey($target->id)->update($data);
  return back()->with('success','Đã cập nhật quyền và trạng thái.');
 }

 public function deleteUser(Request $r,int $id){
  $this->changeDeletionState($r,$id,false);
  return back()->with('success','Đã chuyển tài khoản vào mục Đã xóa. Lịch sử thi và điểm số vẫn được giữ lại.');
 }

 public function restoreUser(Request $r,int $id){
  $this->changeDeletionState($r,$id,true);
  return back()->with('success','Đã khôi phục tài khoản với vai trò và trạng thái cũ.');
 }

 private function changeDeletionState(Request $r,int $id,bool $restore):void{
  abort_unless($r->user()->isAdmin(),403);
  $adminId=(int)$r->user()->id;
  if($id===$adminId)$this->fail('Bạn không thể xóa hoặc khôi phục tài khoản đang đăng nhập.');
  DB::transaction(function() use ($adminId,$id,$restore){
   // Khóa theo cùng thứ tự, kể cả khi hai quản trị viên thao tác đồng thời.
   $accounts=User::withTrashed()->whereIn('id',[$adminId,$id])->orderBy('id')
    ->lockForUpdate()->get()->keyBy('id');
   $admin=$accounts->get($adminId);
   abort_unless($admin && !$admin->trashed() && $admin->isAdmin() && $admin->trang_thai==='hoat_dong',403);
   $target=$accounts->get($id);
   abort_unless($target && $target->trashed()===$restore,404);
   if($restore){
    $target->restore();
   }else{
    $target->increment('phien_dang_nhap');
    $target->delete();
   }
  },3);
 }
 public function attempts(Request $r,ExamService $service){
  $manager=$this->manager();
  $service->expireDue();
  $f=$r->validate(['exam'=>'nullable|integer','user'=>'nullable|integer','status'=>'nullable|in:dang_lam,da_nop,het_gio']);
  $query=$this->attemptQuery()->join('nguoi_dung as u','u.id','=','l.nguoi_dung_id')->select('l.*','u.ho_ten','u.email','d.tieu_de');
  foreach(['exam'=>'de_thi_id','user'=>'nguoi_dung_id','status'=>'trang_thai'] as $key=>$col) if(!empty($f[$key]))$query->where('l.'.$col,$f[$key]);
  $completed=(clone $query)->where('l.trang_thai','<>','dang_lam');
  $summary=['count'=>(clone $query)->count(),'completed'=>(clone $completed)->count(),'avg'=>(clone $completed)->avg('l.tong_diem'),'max'=>(clone $completed)->max('l.tong_diem')];
  $attempts=$query->orderByDesc('l.id')->paginate(20)->withQueryString();
  $exams=$this->ownedQuery(DB::table('de_thi'))->orderBy('tieu_de')->get();
  // Giáo viên chỉ thấy người đã thi đề của mình, kể cả tài khoản được xóa mềm.
  $usersQuery=DB::table('nguoi_dung');
  if($manager->isAdmin()){
   $usersQuery->where(function($query){
    $query->whereNull('deleted_at')->orWhereExists(function($attempt){
     $attempt->selectRaw('1')->from('luot_thi')->whereColumn('luot_thi.nguoi_dung_id','nguoi_dung.id');
    });
   });
  }else{
   $usersQuery->whereIn('id',$this->attemptQuery()->select('l.nguoi_dung_id'));
  }
  $users=$usersQuery->select('id','ho_ten','email')->orderBy('ho_ten')->get();
  return view('admin.attempts',compact('attempts','exams','users','summary'));
 }
 public function extendAttempt(Request $r,int $id,ExamService $service){
  abort_unless($this->attemptQuery()->where('l.id',$id)->exists(),404);
  $data=$r->validate(['gia_han_phut'=>'required|integer|between:1,120']);
  $service->extend($id,(int)$data['gia_han_phut']);
  return back()->with('success','Đã gia hạn thời gian làm bài.');
 }
 public function attemptDetail(int $id,ExamService $service){
  abort_unless($this->attemptQuery()->where('l.id',$id)->exists(),404);
  $service->expireDue();
  $a=$this->attemptQuery()->join('nguoi_dung as u','u.id','=','l.nguoi_dung_id')->where('l.id',$id)->select('l.*','u.ho_ten','d.tieu_de')->first();abort_if(!$a,404);
  $rows=$this->ownedQuery(DB::table('chi_tiet_bai_lam as b')->join('cau_hoi as q','q.id','=','b.cau_hoi_id'),'q.giao_vien_id')->leftJoin('dap_an as da',function($join){$join->on('da.id','=','b.dap_an_id')->on('da.cau_hoi_id','=','b.cau_hoi_id');})->where('b.luot_thi_id',$id)->select('b.*','q.noi_dung','da.noi_dung as da_chon')->get();
  $deadline=$service->deadline($a); return view('admin.attempt-detail',compact('a','rows','deadline'));
 }
}
