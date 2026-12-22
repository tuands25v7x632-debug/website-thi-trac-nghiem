<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up(): void {
  // Event gốc không khóa xuyên suốt việc chốt và chấm điểm. Chỉ dùng scheduler Laravel.
  if(DB::getDriverName()==='mysql'){
   $event=DB::selectOne("SELECT STATUS AS status FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE() AND EVENT_NAME='ev_tu_dong_nop_het_gio'");
   if($event && strtoupper($event->status)==='ENABLED') throw new RuntimeException('CSDL v2 đang bật event cũ. Trong Workbench, chạy ALTER EVENT ev_tu_dong_nop_het_gio DISABLE; rồi chạy php artisan migrate lại. Website dùng scheduler Laravel để chốt bài nhất quán.');
  }
  if(!Schema::hasColumn('de_thi','huong_dan'))Schema::table('de_thi',fn(Blueprint $t)=>$t->text('huong_dan')->nullable());
  if(!Schema::hasColumn('de_thi','hien_dap_an'))Schema::table('de_thi',fn(Blueprint $t)=>$t->boolean('hien_dap_an')->default(true));
  if(!Schema::hasColumn('chi_tiet_bai_lam','phien_ban'))Schema::table('chi_tiet_bai_lam',fn(Blueprint $t)=>$t->unsignedInteger('phien_ban')->default(0));
  if(!Schema::hasColumn('chi_tiet_bai_lam','client_token'))Schema::table('chi_tiet_bai_lam',fn(Blueprint $t)=>$t->string('client_token',64)->nullable());
  if(!Schema::hasColumn('nguoi_dung','remember_token'))Schema::table('nguoi_dung',fn(Blueprint $t)=>$t->rememberToken());
 }
 public function down(): void { /* Giữ dữ liệu và cột tương thích khi rollback. */ }
};
