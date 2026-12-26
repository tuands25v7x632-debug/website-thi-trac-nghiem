<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Dùng INT có dấu như khóa chính nguoi_dung.id trong CSDL gốc.
        foreach (['de_thi' => 'fk_de_thi_giao_vien',
                  'cau_hoi' => 'fk_cau_hoi_giao_vien'] as $table => $foreignName) {
            if (!Schema::hasColumn($table, 'giao_vien_id')) {
                Schema::table($table, function (Blueprint $t) use ($foreignName) {
                    $t->integer('giao_vien_id')->nullable();
                    $t->foreign('giao_vien_id', $foreignName)
                        ->references('id')->on('nguoi_dung')
                        ->onDelete('restrict')->onUpdate('cascade');
                });
                continue;
            }

            // Tương thích CSDL đã thêm thủ công; dùng Schema để hỗ trợ cả MySQL và SQLite.
            $hasForeign = false;
            foreach (Schema::getForeignKeys($table) as $foreign) {
                if ($foreign['columns'] === ['giao_vien_id']
                    && $foreign['foreign_table'] === 'nguoi_dung'
                    && $foreign['foreign_columns'] === ['id']) {
                    $hasForeign = true;
                    break;
                }
            }
            if (!$hasForeign) {
                Schema::table($table, function (Blueprint $t) use ($foreignName) {
                    $t->foreign('giao_vien_id', $foreignName)
                        ->references('id')->on('nguoi_dung')
                        ->onDelete('restrict')->onUpdate('cascade');
                });
            }
        }
    }

    public function down(): void
    {
        // Không tự động xóa quyền sở hữu: có thể đã tồn tại trước migration.
        throw new \RuntimeException('Không rollback tự động migration quyền sở hữu đề thi/câu hỏi.');
    }
};
