<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Dữ liệu trình diễn tùy chọn, chạy riêng với DatabaseSeeder.
 * Chỉ thêm dữ liệu và bỏ tiền tố [Demo] của tên cũ; không xóa dữ liệu hay sửa kết quả thi.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $exams = json_decode(
            file_get_contents(__DIR__.'/demo-questions.json'),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $created = DB::transaction(function () use ($exams) {
            $counts = ['subjects' => 0, 'topics' => 0, 'exams' => 0, 'questions' => 0, 'skipped' => 0, 'renamedTopics' => 0, 'renamedExams' => 0];

            foreach ($exams as $data) {
                $subjectId = DB::table('mon_hoc')->where('ten_mon', $data['subject'])->value('id');
                if ($subjectId === null) {
                    $subjectId = DB::table('mon_hoc')->insertGetId(['ten_mon' => $data['subject']]);
                    $counts['subjects']++;
                }

                // Tương thích bộ dữ liệu cũ: chỉ đổi tên đúng các chủ đề
                // và đề đã phát hành, giữ nguyên ID, trạng thái và lượt thi.
                $counts['renamedTopics'] += DB::table('chu_de')->where([
                    'mon_hoc_id' => $subjectId,
                    'ten_chu_de' => '[Demo] '.$data['topic'],
                ])->update(['ten_chu_de' => $data['topic']]);

                $topicIds = DB::table('chu_de')->where([
                    'mon_hoc_id' => $subjectId,
                    'ten_chu_de' => $data['topic'],
                ])->orderBy('id')->pluck('id');

                if ($topicIds->isEmpty()) {
                    $topicIds->push(DB::table('chu_de')->insertGetId([
                        'mon_hoc_id' => $subjectId,
                        'ten_chu_de' => $data['topic'],
                    ]));
                    $counts['topics']++;
                }

                $counts['renamedExams'] += DB::table('de_thi')
                    ->whereIn('chu_de_id', $topicIds)
                    ->where('tieu_de', '[Demo] '.$data['title'])
                    ->update(['tieu_de' => $data['title']]);

                // Kiểm tra mọi chủ đề trùng tên để không tạo lại đề cũ.
                // Nếu có hai chủ đề cùng tên, giữ nguyên ID của cả hai.
                if (DB::table('de_thi')->whereIn('chu_de_id', $topicIds)
                    ->where('tieu_de', $data['title'])->exists()) {
                    $counts['skipped']++;
                    continue;
                }

                $questions = $data['questions'];
                if (!in_array(count($questions), [5, 8], true)) {
                    throw new RuntimeException('Đề demo phải có 5 hoặc 8 câu để tính đủ 10 điểm.');
                }
                $score = count($questions) === 5 ? '2.00' : '1.25';
                $examId = DB::table('de_thi')->insertGetId([
                    'chu_de_id' => $topicIds->first(),
                    'tieu_de' => $data['title'],
                    'thoi_gian_phut' => $data['minutes'],
                    'trang_thai' => 'cong_khai',
                    'huong_dan' => 'Chọn một đáp án đúng cho mỗi câu. Tổng điểm tối đa: 10. Bài làm được tự động lưu và chấm điểm.',
                    'hien_dap_an' => true,
                ]);
                $counts['exams']++;

                foreach ($questions as $index => $question) {
                    if (count($question['answers']) !== 4
                        || count(array_unique($question['answers'])) !== 4
                        || !array_key_exists($question['correct'], $question['answers'])
                        || !in_array($question['level'], ['de', 'trung_binh', 'kho'], true)) {
                        throw new RuntimeException('Câu hỏi demo không hợp lệ: '.$question['question']);
                    }

                    $questionId = DB::table('cau_hoi')->insertGetId([
                        'chu_de_id' => $topicIds->first(),
                        'noi_dung' => $question['question'],
                        'muc_do' => $question['level'],
                    ]);
                    $counts['questions']++;

                    $answers = [];
                    foreach ($question['answers'] as $position => $answer) {
                        $answers[] = [
                            'cau_hoi_id' => $questionId,
                            'noi_dung' => $answer,
                            'la_dap_an_dung' => $position === $question['correct'],
                        ];
                    }
                    DB::table('dap_an')->insert($answers);

                    DB::table('de_thi_cau_hoi')->insert([
                        'de_thi_id' => $examId,
                        'cau_hoi_id' => $questionId,
                        'diem' => $score,
                        'thu_tu' => $index + 1,
                    ]);
                }
            }

            return $counts;
        });

        $this->command?->info(sprintf(
            'Dữ liệu: thêm %d môn, %d chủ đề, %d đề thi, %d câu hỏi; bỏ qua %d đề đã có.',
            $created['subjects'], $created['topics'], $created['exams'],
            $created['questions'], $created['skipped']
        ));
        $this->command?->info(sprintf(
            'Đã bỏ tiền tố cũ khỏi %d chủ đề và %d đề thi.',
            $created['renamedTopics'], $created['renamedExams']
        ));
    }
}
