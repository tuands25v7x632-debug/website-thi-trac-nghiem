@extends('layout')
@section('title',$exam?'Thông tin đề thi':'Tạo đề thi')
@section('content')
<a class="back" href="{{ route('admin.exams') }}">← Danh sách đề thi</a><div class="panel"><h1>{{ $exam?'Thông tin đề thi':'Tạo đề thi' }}</h1>@if($locked)<div class="alert alert-info">Đề đã có lượt thi; cấu trúc và thang điểm được khóa. Bạn có thể ẩn/công bố ở danh sách hoặc tạo đề mới.</div>@endif
<form method="POST" action="{{ route('admin.exam.save',$exam?->id) }}" class="stack">@csrf<fieldset @disabled($locked) class="stack">
<label>Tiêu đề<input class="form-control" name="tieu_de" value="{{ old('tieu_de',$exam?->tieu_de) }}" required maxlength="200"></label>
<div class="form-grid"><label>Chủ đề<select id="exam-topic" name="chu_de_id" class="form-select" required><option value="">Chọn chủ đề</option>@foreach($topics as $t)<option value="{{ $t->id }}" @selected(old('chu_de_id',$exam?->chu_de_id)==$t->id)>{{ $t->ten_chu_de }}</option>@endforeach</select></label><label>Thời lượng (phút)<input class="form-control" type="number" name="thoi_gian_phut" min="1" max="300" value="{{ old('thoi_gian_phut',$exam?->thoi_gian_phut??15) }}" required></label></div>
<label>Hướng dẫn<textarea class="form-control" rows="3" name="huong_dan">{{ old('huong_dan',$exam?->huong_dan) }}</textarea></label>
<div class="form-grid"><label>Trạng thái<select class="form-select" name="trang_thai"><option value="nhap" @selected(old('trang_thai',$exam?->trang_thai)==='nhap')>Bản nháp</option><option value="dong" @selected(old('trang_thai',$exam?->trang_thai)==='dong')>Đóng</option><option value="cong_khai" @selected(old('trang_thai',$exam?->trang_thai)==='cong_khai')>Công bố</option></select></label><label>Công bố đáp án sau thi<select class="form-select" name="hien_dap_an"><option value="1" @selected(old('hien_dap_an',$exam?->hien_dap_an??1)==1)>Có</option><option value="0" @selected(old('hien_dap_an',$exam?->hien_dap_an??1)==0)>Không</option></select></label></div>
<h2>Chọn câu hỏi</h2><p>Chọn các câu cùng chủ đề và nhập điểm cho từng câu.</p>
<div class="actions">
    <input type="checkbox" id="select-all-questions" aria-describedby="selection-summary" disabled>
    <label for="select-all-questions">Chọn tất cả</label>
    <p id="selection-summary" class="tag" role="status"></p>
</div>
<div class="question-selector">
@forelse($questions as $q)
<div class="select-row" data-topic="{{ $q->chu_de_id }}"><label><input type="checkbox" name="questions[]" value="{{ $q->id }}" @checked(in_array($q->id,old('questions',$selected->keys()->all())))> {{ $q->noi_dung }} <small>({{ $q->ten_chu_de }})</small></label><label>Điểm<input type="number" class="form-control point-input" name="points[{{ $q->id }}]" min="0.01" max="999.99" step="0.01" value="{{ old('points.'.$q->id,$selected->get($q->id)?->diem??1) }}"></label></div>
@empty<p>Vui lòng tạo ngân hàng câu hỏi trước.</p>@endforelse
</div><button class="btn btn-primary">Lưu đề thi</button></fieldset></form></div>
@endsection
