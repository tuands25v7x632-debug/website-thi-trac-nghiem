@extends('layout')
@section('title','Khám phá đề thi')
@section('content')
<section class="hero"><div><p class="eyebrow">HỌC TẬP VÀ TỰ ĐÁNH GIÁ</p><h1>Kiến thức vững vàng,<br>tự tin mỗi lần thi.</h1><p>Luyện tập theo môn học, làm bài có thời gian và theo dõi kết quả của bạn.</p><a href="#list" class="btn btn-white">Khám phá đề thi ↓</a></div><div class="hero-card"><div class="hero-icon">✓</div><span>Ôn tập theo tiến độ</span><strong>{{ $exams->total() }} đề thi</strong><p>Tìm bài thi phù hợp với kiến thức của bạn.</p><div class="progress-line"><span></span></div></div></section>
<section id="list" class="section-heading"><div><h2>Danh sách đề thi</h2><p>Tìm kiếm và chọn bài thi để bắt đầu.</p></div><span>{{ $exams->total() }} kết quả</span></section>
<form class="panel filters" method="GET" action="{{ route('home') }}">
<label>Tìm kiếm<input class="form-control" name="q" value="{{ request('q') }}" placeholder="Tên đề, môn học, giáo viên..."></label>
<label>Môn học<select class="form-select" name="mon"><option value="">Tất cả môn học</option>@foreach($subjects as $s)<option value="{{ $s->id }}" @selected((string)request('mon')===(string)$s->id)>{{ $s->ten_mon }}</option>@endforeach</select></label>
<label>Chủ đề<select class="form-select" name="chu_de"><option value="">Tất cả chủ đề</option>@foreach($topics as $c)<option value="{{ $c->id }}" @selected((string)request('chu_de')===(string)$c->id)>{{ $c->ten_chu_de }}</option>@endforeach</select></label>
<button class="btn btn-primary">Tìm kiếm</button><a class="btn btn-light" href="{{ route('home') }}">Xóa lọc</a></form>
<div class="exam-grid">@forelse($exams as $exam)
<article class="exam-card"><div class="exam-top"><span class="exam-symbol">✎</span><span class="tag">{{ $exam->ten_mon }}</span></div><h3>{{ $exam->tieu_de }}</h3><p>{{ $exam->ten_chu_de }}<span class="exam-author">Người ra đề: <strong>{{ $exam->ten_giao_vien ?: 'Chưa cập nhật' }}</strong></span></p><div class="meta"><span>{{ $exam->so_cau }} câu hỏi</span><span>⏱ {{ $exam->thoi_gian_phut }} phút</span></div><a href="{{ route('exam.show',$exam->id) }}" class="btn btn-outline-primary full">Xem đề thi →</a></article>
@empty <div class="panel empty">Chưa tìm thấy đề thi phù hợp.</div>@endforelse</div>
{{ $exams->links() }}
@endsection
