@extends('layout')
@section('title',$question?'Sửa câu hỏi':'Thêm câu hỏi')
@section('content')
<a class="back" href="{{ route('admin.questions') }}">← Ngân hàng câu hỏi</a>
<div class="panel"><h1>{{ $question?'Thông tin câu hỏi':'Thêm câu hỏi' }}</h1>@if($locked)<div class="alert alert-info">Câu hỏi đã được sử dụng trong đề thi, không thể sửa nội dung hoặc đáp án. Hãy thêm câu hỏi mới.</div>@endif
<form method="POST" action="{{ route('admin.question.save',$question?->id) }}" class="stack">@csrf
<fieldset @disabled($locked) class="stack"><label>Chủ đề<select class="form-select" name="chu_de_id" required><option value="">Chọn chủ đề</option>@foreach($topics as $t)<option value="{{ $t->id }}" @selected(old('chu_de_id',$question?->chu_de_id)==$t->id)>{{ $t->ten_chu_de }}</option>@endforeach</select></label><label>Nội dung<textarea class="form-control" name="noi_dung" rows="4" required>{{ old('noi_dung',$question?->noi_dung) }}</textarea></label><label>Mức độ<select name="muc_do" class="form-select">@foreach(['de'=>'Dễ','trung_binh'=>'Trung bình','kho'=>'Khó'] as $k=>$v)<option value="{{ $k }}" @selected(old('muc_do',$question?->muc_do)===$k)>{{ $v }}</option>@endforeach</select></label>
<h2>Phương án trả lời</h2><p>Nhập bốn phương án, chọn một đáp án đúng.</p>
@for($i=0;$i<4;$i++)<div class="option-edit"><label><input type="radio" name="correct" value="{{ $i }}" @checked((string)old('correct',($answers->get($i)?->la_dap_an_dung? $i : -1))===(string)$i) required> {{ chr(65+$i) }} đúng</label><input aria-label="Phương án {{ chr(65+$i) }}" class="form-control" name="answers[]" value="{{ old('answers.'.$i,$answers->get($i)?->noi_dung) }}" required></div>@endfor
<button class="btn btn-primary">Lưu câu hỏi</button></fieldset></form></div>
@endsection
