<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 private $tables=['nguoi_dung','mon_hoc','chu_de','de_thi','cau_hoi','dap_an','de_thi_cau_hoi','luot_thi','chi_tiet_bai_lam'];
 public function up(): void {
  // Có thể dùng DB đã import v2. Không xóa dữ liệu sẵn có.
  $existing=array_filter($this->tables,fn($t)=>Schema::hasTable($t));
  if(count($existing)===count($this->tables)){
   foreach(['nguoi_dung'=>['ho_ten','email','mat_khau','vai_tro','trang_thai'],'mon_hoc'=>['ten_mon'],'luot_thi'=>['han_nop_luc','hoat_dong_cuoi_luc','gia_han_phut','so_lan_mat_ket_noi'],'chi_tiet_bai_lam'=>['cap_nhat_luc']] as $t=>$fields)
    foreach($fields as $field)if(!Schema::hasColumn($t,$field))throw new RuntimeException("CSDL không đúng phiên bản 2: thiếu {$t}.{$field}");
   return;
  }
  if(count($existing)) throw new RuntimeException('CSDL đã có một phần bảng. Hãy kiểm tra backup và dùng CSDL mới hoặc import đủ 9 bảng phiên bản 2.');
  Schema::create('nguoi_dung',function(Blueprint $t){
   $t->integer('id',true);$t->string('ho_ten',100);$t->string('email',100)->unique();$t->string('mat_khau',255);
   $t->enum('vai_tro',['admin','giao_vien','sinh_vien'])->default('sinh_vien');$t->enum('trang_thai',['hoat_dong','khoa'])->default('hoat_dong');
  });
  Schema::create('mon_hoc',function(Blueprint $t){$t->integer('id',true);$t->string('ten_mon',100)->unique();});
  Schema::create('chu_de',function(Blueprint $t){
   $t->integer('id',true);$t->integer('mon_hoc_id');$t->foreign('mon_hoc_id')->references('id')->on('mon_hoc')->restrictOnDelete()->cascadeOnUpdate();$t->string('ten_chu_de',150);
  });
  Schema::create('de_thi',function(Blueprint $t){
   $t->integer('id',true);$t->integer('chu_de_id');$t->foreign('chu_de_id')->references('id')->on('chu_de')->restrictOnDelete()->cascadeOnUpdate();
   $t->string('tieu_de',200);$t->integer('thoi_gian_phut')->default(45);$t->enum('trang_thai',['nhap','cong_khai','dong'])->default('nhap');
  });
  Schema::create('cau_hoi',function(Blueprint $t){
   $t->integer('id',true);$t->integer('chu_de_id');$t->foreign('chu_de_id')->references('id')->on('chu_de')->restrictOnDelete()->cascadeOnUpdate();
   $t->text('noi_dung');$t->enum('muc_do',['de','trung_binh','kho'])->default('trung_binh');
  });
  Schema::create('dap_an',function(Blueprint $t){
   $t->integer('id',true);$t->integer('cau_hoi_id');$t->foreign('cau_hoi_id')->references('id')->on('cau_hoi')->cascadeOnDelete()->cascadeOnUpdate();$t->text('noi_dung');$t->boolean('la_dap_an_dung')->default(false);
  });
  Schema::create('de_thi_cau_hoi',function(Blueprint $t){
   $t->integer('id',true);$t->integer('de_thi_id');$t->integer('cau_hoi_id');
   $t->foreign('de_thi_id')->references('id')->on('de_thi')->cascadeOnDelete()->cascadeOnUpdate();$t->foreign('cau_hoi_id')->references('id')->on('cau_hoi')->restrictOnDelete()->cascadeOnUpdate();
   $t->decimal('diem',5,2)->default(1);$t->integer('thu_tu')->default(1);$t->unique(['de_thi_id','cau_hoi_id'],'uq_de_thi_cau_hoi');
  });
  Schema::create('luot_thi',function(Blueprint $t){
   $t->integer('id',true);$t->integer('nguoi_dung_id');$t->integer('de_thi_id');
   $t->foreign('nguoi_dung_id')->references('id')->on('nguoi_dung')->restrictOnDelete()->cascadeOnUpdate();$t->foreign('de_thi_id')->references('id')->on('de_thi')->restrictOnDelete()->cascadeOnUpdate();
   $t->dateTime('bat_dau_luc')->useCurrent();$t->dateTime('nop_bai_luc')->nullable();$t->decimal('tong_diem',5,2)->nullable();
   $t->enum('trang_thai',['dang_lam','da_nop','het_gio'])->default('dang_lam');$t->dateTime('han_nop_luc')->nullable();$t->dateTime('hoat_dong_cuoi_luc')->nullable();$t->integer('gia_han_phut')->default(0);$t->integer('so_lan_mat_ket_noi')->default(0);
   $t->index(['trang_thai','han_nop_luc'],'idx_luot_thi_han');$t->index(['nguoi_dung_id','de_thi_id','trang_thai'],'idx_luot_thi_resume');
  });
  Schema::create('chi_tiet_bai_lam',function(Blueprint $t){
   $t->integer('id',true);$t->integer('luot_thi_id');$t->integer('cau_hoi_id');$t->integer('dap_an_id')->nullable();
   $t->foreign('luot_thi_id')->references('id')->on('luot_thi')->cascadeOnDelete()->cascadeOnUpdate();$t->foreign('cau_hoi_id')->references('id')->on('cau_hoi')->restrictOnDelete()->cascadeOnUpdate();$t->foreign('dap_an_id')->references('id')->on('dap_an')->restrictOnDelete()->cascadeOnUpdate();
   $t->decimal('diem_dat_duoc',5,2)->default(0);$t->dateTime('cap_nhat_luc')->useCurrent();$t->unique(['luot_thi_id','cau_hoi_id'],'uq_luot_thi_cau_hoi');
  });
  if(DB::getDriverName()==='mysql'){
   DB::unprepared("CREATE TRIGGER trg_luot_thi_truoc_khi_them BEFORE INSERT ON luot_thi FOR EACH ROW BEGIN DECLARE v_phut INT; SELECT thoi_gian_phut INTO v_phut FROM de_thi WHERE id=NEW.de_thi_id; SET NEW.bat_dau_luc=NOW(); SET NEW.han_nop_luc=DATE_ADD(NEW.bat_dau_luc,INTERVAL v_phut MINUTE); SET NEW.hoat_dong_cuoi_luc=NOW(); END");
  }
 }
 public function down(): void {
  // Không hủy CSDL gốc khi rollback; dùng migrate:fresh chỉ với DB thử nghiệm.
  throw new RuntimeException('Không rollback tự động bảng nghiệp vụ. Hãy sao lưu và xóa thủ công nếu thực sự muốn.');
 }
};
