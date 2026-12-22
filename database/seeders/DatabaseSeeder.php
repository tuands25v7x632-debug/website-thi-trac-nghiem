<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class DatabaseSeeder extends Seeder {
 public function run():void{
  // Chỉ tạo dữ liệu học tập mẫu, không tạo tài khoản hoặc mật khẩu mặc định.
  if(DB::table('mon_hoc')->exists()){$this->command?->warn('CSDL đã có môn học; bỏ qua dữ liệu mẫu để bảo toàn dữ liệu.');return;}
  DB::transaction(function(){
   $data=[
    ['Tin học','Kiến thức web','Kiểm tra kiến thức HTML và CSS',15,[
      ['HTML dùng để làm gì?',['Tạo cấu trúc trang web','Lưu trữ CSDL','Biên dịch PHP','Quản lý mật khẩu'],0,'de'],
      ['Thẻ nào tạo liên kết?',['<p>','<a>','<div>','<ul>'],1,'de'],
      ['CSS dùng thuộc tính nào để đổi màu chữ?',['font','color','background','margin'],1,'de'],
      ['Thuộc tính HTML nào cung cấp mô tả thay thế cho ảnh?',['src','title','alt','href'],2,'trung_binh'],
      ['CSS display nào phù hợp để bố trí một hàng linh hoạt?',['block','none','flex','inline'],2,'trung_binh'],
      ['HTTP 404 có ý nghĩa gì?',['Thành công','Không tìm thấy tài nguyên','Máy chủ đang bận','Chuyển hướng'],1,'de']
    ]],
    ['Tin học','Cơ sở dữ liệu','Ôn tập MySQL và CSDL quan hệ',20,[
      ['Khóa chính dùng để làm gì?',['Định danh duy nhất bản ghi','Ẩn bảng','Tăng độ dài tên','Xóa toàn bộ dữ liệu'],0,'de'],
      ['Khóa ngoại thể hiện điều gì?',['Đường dẫn file','Quan hệ tham chiếu giữa bảng','Định dạng văn bản','Tên máy chủ'],1,'de'],
      ['Câu lệnh nào đọc dữ liệu?',['INSERT','UPDATE','SELECT','DELETE'],2,'de'],
      ['Ràng buộc nào ngăn giá trị trùng lặp?',['DEFAULT','UNIQUE','NULL','ORDER BY'],1,'trung_binh'],
      ['Transaction có thể làm gì khi thao tác thất bại?',['Rollback','Tắt máy','Xóa schema','Tăng tốc CPU'],0,'trung_binh'],
      ['COUNT(*) trả về gì?',['Tổng số dòng','Tên cột','Giá trị nhỏ nhất','Tên bảng'],0,'de']
    ]],
    ['Toán học','Toán cơ bản','Luyện tập toán cơ bản',10,[
      ['12 + 8 bằng bao nhiêu?',['18','19','20','21'],2,'de'],
      ['5 × 7 bằng bao nhiêu?',['30','35','40','45'],1,'de'],
      ['50% của 80 bằng bao nhiêu?',['20','30','40','50'],2,'de'],
      ['Giải x + 3 = 10.',['3','7','10','13'],1,'trung_binh'],
      ['Diện tích hình chữ nhật dài 8, rộng 3?',['11','22','24','48'],2,'de']
    ]],
   ];
   foreach($data as [$subject,$topic,$title,$minutes,$qs]){
    $sid=DB::table('mon_hoc')->where('ten_mon',$subject)->value('id')??DB::table('mon_hoc')->insertGetId(['ten_mon'=>$subject]);
    $cid=DB::table('chu_de')->insertGetId(['mon_hoc_id'=>$sid,'ten_chu_de'=>$topic]);
    $exam=DB::table('de_thi')->insertGetId(['chu_de_id'=>$cid,'tieu_de'=>$title,'thoi_gian_phut'=>$minutes,'trang_thai'=>'cong_khai','huong_dan'=>'Chọn một đáp án đúng cho mỗi câu. Hệ thống tự lưu và chấm điểm.','hien_dap_an'=>true]);
    foreach($qs as $i=>[$question,$answers,$correct,$level]){
     $qid=DB::table('cau_hoi')->insertGetId(['chu_de_id'=>$cid,'noi_dung'=>$question,'muc_do'=>$level]);
     foreach($answers as $j=>$answer)DB::table('dap_an')->insert(['cau_hoi_id'=>$qid,'noi_dung'=>$answer,'la_dap_an_dung'=>$j===$correct]);
     DB::table('de_thi_cau_hoi')->insert(['de_thi_id'=>$exam,'cau_hoi_id'=>$qid,'diem'=>1,'thu_tu'=>$i+1]);
    }
   }
  });
 }
}
