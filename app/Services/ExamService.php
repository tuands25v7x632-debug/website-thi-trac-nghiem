<?php
namespace App\Services;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ExamService {
 public function deadline(object $a): Carbon {
  // han_nop_luc là hạn gốc; gia_han_phut chỉ cộng đúng một lần.
  $base=$a->han_nop_luc;
  if(!$base){
   $minutes=(int)DB::table('de_thi')->where('id',$a->de_thi_id)->value('thoi_gian_phut');
   $base=Carbon::parse($a->bat_dau_luc)->addMinutes($minutes);
  }
  return Carbon::parse($base)->addMinutes(max(0,(int)$a->gia_han_phut));
 }
 public function remaining(object $a):int{return max(0,$this->deadline($a)->timestamp-now()->timestamp);}
 private function ensureDetails(object $a):void{
  // Tương thích lượt thi cũ: SQL v2 chỉ thêm chi tiết khi chọn đáp án.
  $ids=DB::table('de_thi_cau_hoi')->where('de_thi_id',$a->de_thi_id)->pluck('cau_hoi_id');
  foreach($ids as $qid)DB::table('chi_tiet_bai_lam')->insertOrIgnore(['luot_thi_id'=>$a->id,'cau_hoi_id'=>$qid,'cap_nhat_luc'=>now()]);
 }

 public function start(int $user, int $exam): int {
  return DB::transaction(function() use ($user,$exam) {
   $account=DB::table('nguoi_dung')->where('id',$user)->lockForUpdate()->first();
   abort_unless($account && $account->trang_thai==='hoat_dong',403);
   $de=DB::table('de_thi')->where('id',$exam)->lockForUpdate()->first();
   abort_if(!$de,404);
   $existing=DB::table('luot_thi')->where(['nguoi_dung_id'=>$user,'de_thi_id'=>$exam,'trang_thai'=>'dang_lam'])->lockForUpdate()->first();
   if ($existing) {
    if (now()->lt($this->deadline($existing))) return $existing->id;
    $this->finishLocked($existing,true);
    return $existing->id;
   }
   abort_unless($de->trang_thai==='cong_khai',404);
   $questions=DB::table('de_thi_cau_hoi')->where('de_thi_id',$exam)->get();
   abort_if($questions->isEmpty() || $questions->sum('diem')>999.99 || $de->thoi_gian_phut<1,422,'Đề thi chưa hợp lệ.');
   $start=now();
   $id=DB::table('luot_thi')->insertGetId(['nguoi_dung_id'=>$user,'de_thi_id'=>$exam,'bat_dau_luc'=>$start,'han_nop_luc'=>$start->copy()->addMinutes($de->thoi_gian_phut),'hoat_dong_cuoi_luc'=>$start,'trang_thai'=>'dang_lam','tong_diem'=>null]);
   foreach($questions as $q) DB::table('chi_tiet_bai_lam')->insert(['luot_thi_id'=>$id,'cau_hoi_id'=>$q->cau_hoi_id,'cap_nhat_luc'=>$start]);
   return $id;
  },3);
 }
 private function owned(int $id,int $user) {
  $attempt=DB::table('luot_thi')->where('id',$id)->where('nguoi_dung_id',$user)->lockForUpdate()->first();
  abort_if(!$attempt,404);return $attempt;
 }
 public function refresh(int $id,int $user) {
  return DB::transaction(function()use($id,$user){
   $a=$this->owned($id,$user);
   if($a->trang_thai==='dang_lam' && now()->gte($this->deadline($a))) $this->finishLocked($a,true);
   elseif($a->trang_thai==='dang_lam') $this->ensureDetails($a);
   return DB::table('luot_thi')->where('id',$id)->first();
  },3);
 }
 public function save(int $id,int $user,array $data):array {
  return DB::transaction(function()use($id,$user,$data){
   $a=$this->owned($id,$user);
   if($a->trang_thai==='dang_lam' && now()->gte($this->deadline($a))){
    $this->finishLocked($a,true);return ['status'=>409,'message'=>'Đã hết giờ.','closed'=>true];
   }
   if($a->trang_thai!=='dang_lam') return ['status'=>409,'message'=>'Lượt thi đã kết thúc.','closed'=>true];
   $detail=DB::table('chi_tiet_bai_lam')->where('luot_thi_id',$id)->where('cau_hoi_id',$data['cau_hoi_id'])->first();
   if(!$detail) throw ValidationException::withMessages(['cau_hoi_id'=>'Câu hỏi không thuộc lượt thi.']);
   if($data['dap_an_id']!==null && !DB::table('dap_an')->where(['id'=>$data['dap_an_id'],'cau_hoi_id'=>$data['cau_hoi_id']])->exists()) throw ValidationException::withMessages(['dap_an_id'=>'Đáp án không thuộc câu hỏi.']);
   // Token cho phép gửi lại khi máy chủ đã lưu nhưng phản hồi bị mất.
   if($detail->client_token===$data['token']) return ['status'=>200,'version'=>(int)$detail->phien_ban,'answer'=>$detail->dap_an_id];
   if((int)$detail->phien_ban!==(int)$data['version']) return ['status'=>409,'conflict'=>true,'message'=>'Đáp án đã thay đổi ở phiên khác.','version'=>(int)$detail->phien_ban,'answer'=>$detail->dap_an_id];
   $version=$detail->phien_ban+1;
   DB::table('chi_tiet_bai_lam')->where('id',$detail->id)->update(['dap_an_id'=>$data['dap_an_id'],'cap_nhat_luc'=>now(),'phien_ban'=>$version,'client_token'=>$data['token']]);
   DB::table('luot_thi')->where('id',$id)->update(['hoat_dong_cuoi_luc'=>now()]);
   return ['status'=>200,'version'=>$version,'answer'=>$data['dap_an_id']];
  },3);
 }
 public function heartbeat(int $id,int $user,bool $reconnected=false):array{
  return DB::transaction(function()use($id,$user,$reconnected){
   $a=$this->owned($id,$user);
   if($a->trang_thai==='dang_lam' && now()->gte($this->deadline($a)))$this->finishLocked($a,true);
   elseif($a->trang_thai==='dang_lam'){
    $update=['hoat_dong_cuoi_luc'=>now()];
    if($reconnected)$update['so_lan_mat_ket_noi']=DB::raw('so_lan_mat_ket_noi + 1');
    DB::table('luot_thi')->where('id',$id)->update($update);
   }
   $a=DB::table('luot_thi')->where('id',$id)->first();
   return ['closed'=>$a->trang_thai!=='dang_lam','remaining'=>$this->remaining($a)];
  },3);
 }
 public function submit(int $id,int $user):void{
  DB::transaction(function()use($id,$user){
   $a=$this->owned($id,$user);
   if($a->trang_thai==='dang_lam') $this->finishLocked($a,now()->gte($this->deadline($a)));
  },3);
 }
 public function expireDue():int {
  $count=0;
  DB::table('luot_thi')->where('trang_thai','dang_lam')->where(function($q){$q->where('han_nop_luc','<=',now())->orWhereNull('han_nop_luc');})->select('id')->chunkById(100,function($rows)use(&$count){
   foreach($rows as $row) DB::transaction(function()use($row,&$count){
    $a=DB::table('luot_thi')->where('id',$row->id)->lockForUpdate()->first();
    if($a && $a->trang_thai==='dang_lam' && now()->gte($this->deadline($a))){$this->finishLocked($a,true);$count++;}
   },3);
  });
  return $count;
 }
 public function extend(int $id,int $minutes):void{
  DB::transaction(function()use($id,$minutes){
   $a=DB::table('luot_thi')->where('id',$id)->lockForUpdate()->first();abort_if(!$a,404);
   if($a->trang_thai!=='dang_lam'||$this->remaining($a)===0)throw ValidationException::withMessages(['gia_han_phut'=>'Chỉ gia hạn lượt đang thi còn thời gian.']);
   if($minutes<1||$minutes>120||$a->gia_han_phut+$minutes>180)throw ValidationException::withMessages(['gia_han_phut'=>'Mỗi lần 1–120 phút, tổng gia hạn tối đa 180 phút.']);
   DB::table('luot_thi')->where('id',$id)->update(['gia_han_phut'=>$a->gia_han_phut+$minutes]);
  },3);
 }
 private function finishLocked(object $a,bool $expired):void{
  // Khóa lượt thi được giữ trong transaction của caller; điểm tính bằng số nguyên cent.
  $rows=DB::table('chi_tiet_bai_lam as c')->join('de_thi_cau_hoi as d',function($j)use($a){$j->on('d.cau_hoi_id','=','c.cau_hoi_id')->where('d.de_thi_id','=',$a->de_thi_id);})
    ->leftJoin('dap_an as da',function($j){$j->on('da.id','=','c.dap_an_id')->on('da.cau_hoi_id','=','c.cau_hoi_id');})
    ->where('c.luot_thi_id',$a->id)->select('c.id','d.diem','da.la_dap_an_dung')->get();
  $total=0;
  foreach($rows as $row){$score=$row->la_dap_an_dung?(int)round((float)$row->diem*100):0;$total+=$score;DB::table('chi_tiet_bai_lam')->where('id',$row->id)->update(['diem_dat_duoc'=>$score/100]);}
  DB::table('luot_thi')->where('id',$a->id)->update(['tong_diem'=>$total/100,'trang_thai'=>$expired?'het_gio':'da_nop','nop_bai_luc'=>$expired?$this->deadline($a):now()]);
 }
}
