<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('nguoi_dung', function (Blueprint $table) {
            $table->softDeletes();
            // Không cho phiên cũ hoạt động trở lại khi khôi phục tài khoản.
            $table->unsignedInteger('phien_dang_nhap')->default(0);
        });
    }

    public function down(): void
    {
        // Giữ nguyên dữ liệu đánh dấu xóa, tránh vô tình kích hoạt lại tài khoản.
        if (DB::table('nguoi_dung')->whereNotNull('deleted_at')->exists()) {
            throw new RuntimeException('Còn tài khoản đã xóa mềm. Cần xử lý các tài khoản này trước khi hoàn tác.');
        }
        Schema::table('nguoi_dung', function (Blueprint $table) {
            $table->dropColumn(['deleted_at', 'phien_dang_nhap']);
        });
    }
};
