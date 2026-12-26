<?php
namespace App\Http\Controllers;
use App\Services\ExamService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
class StudentController {
 public function index(Request $r){
  $f=$r->validate(['q'=>'nullable|string|max:100','mon'=>'nullable|integer','chu_de'=>'nullable|integer']);
  $query=DB::table('de_thi as d')->join('chu_de as c','c.id','=','d.chu_de_id')->join('mon_hoc as m','m.id','=','c.mon_hoc_id')->leftJoin('nguoi_dung as gv','gv.id','=','d.giao_vien_id')->where('d.trang_thai','cong_khai')
   ->select('d.*','c.ten_chu_de','m.ten_mon','gv.ho_ten as ten_giao_vien')->selectSub(DB::table('de_thi_cau_hoi')->selectRaw('COUNT(*)')->whereColumn('de_thi_id','d.id'),'so_cau');
  if(!empty($f['q']))$query->where(function($q)use($f){$term='%'.$f['q'].'%';$q->where('d.tieu_de','like',$term)->orWhere('c.ten_chu_de','like',$term)->orWhere('m.ten_mon','like',$term)->orWhere('gv.ho_ten','like',$term);});
  if(!empty($f['mon']))$query->where('m.id',$f['mon']);
  if(!empty($f['chu_de']))$query->where('c.id',$f['chu_de']);
  $exams=$query->orderByDesc('d.id')->paginate(9)->withQueryString();
  $subjects=DB::table('mon_hoc')->orderBy('ten_mon')->get();$topics=DB::table('chu_de')->orderBy('ten_chu_de')->get();
  return view('student.home',compact('exams','subjects','topics'));
 }
 public function show(int $exam){
  $de=DB::table('de_thi as d')->join('chu_de as c','c.id','=','d.chu_de_id')->join('mon_hoc as m','m.id','=','c.mon_hoc_id')->leftJoin('nguoi_dung as gv','gv.id','=','d.giao_vien_id')->where('d.id',$exam)->where('d.trang_thai','cong_khai')->select('d.*','c.ten_chu_de','m.ten_mon','gv.ho_ten as ten_giao_vien')->first();abort_if(!$de,404);
  $count=DB::table('de_thi_cau_hoi')->where('de_thi_id',$exam)->count();$max=DB::table('de_thi_cau_hoi')->where('de_thi_id',$exam)->sum('diem');
  return view('student.detail',compact('de','count','max'));
 }
 public function start(Request $r,int $exam,ExamService $service){$id=$service->start($r->user()->id,$exam);return redirect()->route('attempt.show',$id);}
 public function attempt(Request $r,int $id,ExamService $service){
  $a=$service->refresh($id,$r->user()->id);if($a->trang_thai!=='dang_lam')return redirect()->route('attempt.result',$id);
  $de=DB::table('de_thi')->find($a->de_thi_id);
  $questions=DB::table('chi_tiet_bai_lam as b')->join('cau_hoi as q','q.id','=','b.cau_hoi_id')->join('de_thi_cau_hoi as d',function($j)use($a){$j->on('d.cau_hoi_id','=','q.id')->where('d.de_thi_id','=',$a->de_thi_id);})
   ->where('b.luot_thi_id',$id)->orderBy('d.thu_tu')->select('q.id','q.noi_dung','d.diem','b.dap_an_id','b.phien_ban')->get();
  // Không đưa cờ đáp án đúng vào dữ liệu phía client.
  $answers=DB::table('dap_an')->whereIn('cau_hoi_id',$questions->pluck('id'))->select('id','cau_hoi_id','noi_dung')->orderBy('id')->get()->groupBy('cau_hoi_id');
  $remaining=$service->remaining($a);
  return response()->view('student.attempt',compact('a','de','questions','answers','remaining'))->header('Cache-Control','no-store');
 }
 public function save(Request $r,int $id,ExamService $service){
  $data=$r->validate(['cau_hoi_id'=>'required|integer','dap_an_id'=>'present|nullable|integer','version'=>'required|integer|min:0','token'=>'required|string|max:64']);
  // Validate returns numeric form strings as-is; cast answer for precise comparisons.
  $data['dap_an_id']=$data['dap_an_id']===null?null:(int)$data['dap_an_id'];
  $result=$service->save($id,$r->user()->id,$data);$status=$result['status'];unset($result['status']);return response()->json($result,$status);
 }
 public function reconnect(Request $r,int $id,ExamService $service){return response()->json($service->heartbeat($id,$r->user()->id,true));}
 public function heartbeat(Request $r,int $id,ExamService $service){return response()->json($service->heartbeat($id,$r->user()->id));}
 public function submit(Request $r,int $id,ExamService $service){
  $service->submit($id,$r->user()->id);return $r->expectsJson()?response()->json(['url'=>route('attempt.result',$id)]):redirect()->route('attempt.result',$id);
 }
 public function history(Request $r,ExamService $service){
  $service->expireDue();
  $attempts=DB::table('luot_thi as l')->join('de_thi as d','d.id','=','l.de_thi_id')->where('l.nguoi_dung_id',$r->user()->id)->select('l.*','d.tieu_de')->orderByDesc('l.id')->paginate(15);
  return view('student.history',compact('attempts'));
 }
 public function result(Request $r,int $id,ExamService $service){
  $a=$service->refresh($id,$r->user()->id);if($a->trang_thai==='dang_lam')return redirect()->route('attempt.show',$id);
  $de=DB::table('de_thi')->find($a->de_thi_id);
  $rows=DB::table('de_thi_cau_hoi as d')->join('cau_hoi as q','q.id','=','d.cau_hoi_id')
   ->leftJoin('chi_tiet_bai_lam as b',function($j)use($id){$j->on('b.cau_hoi_id','=','q.id')->where('b.luot_thi_id','=',$id);})
   ->leftJoin('dap_an as da','da.id','=','b.dap_an_id')->where('d.de_thi_id',$a->de_thi_id)->orderBy('d.thu_tu')
   ->select('q.id','q.noi_dung','d.diem','b.dap_an_id','da.la_dap_an_dung','da.noi_dung as da_chon')->selectRaw('COALESCE(b.diem_dat_duoc,0) AS diem_dat_duoc')->get();
  $correct=$rows->where('la_dap_an_dung',1)->count();$blank=$rows->whereNull('dap_an_id')->count();$wrong=$rows->count()-$correct-$blank;$max=$rows->sum('diem');
  $correctAnswers=$de->hien_dap_an?DB::table('dap_an')->whereIn('cau_hoi_id',$rows->pluck('id'))->where('la_dap_an_dung',true)->pluck('noi_dung','cau_hoi_id'):collect();
  return view('student.result',compact('a','de','rows','correct','blank','wrong','max','correctAnswers'));
 }
}
