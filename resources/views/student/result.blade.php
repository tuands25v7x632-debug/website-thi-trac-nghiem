@extends('layout')
@section('title','Kết quả bài thi')
@section('content')
<section class="result-banner"><div><span class="tag">{{ $a->trang_thai==='het_gio'?'Hết giờ':'Đã nộp bài' }}</span><h1>Kết quả bài thi</h1><p>{{ $de->tieu_de }}</p></div><div class="score"><strong>{{ number_format($a->tong_diem,2,',','.') }}</strong><span>/ {{ number_format($max,2,',','.') }} điểm</span></div></section>
<div class="metrics result-metrics"><div><small>Đúng</small><strong class="text-success">{{ $correct }}</strong></div><div><small>Sai</small><strong class="text-danger">{{ $wrong }}</strong></div><div><small>Chưa trả lời</small><strong>{{ $blank }}</strong></div></div>
<div class="section-heading"><h2>Chi tiết bài làm</h2><a class="btn btn-outline-primary" href="{{ route('history') }}">Lịch sử thi</a></div>
@if($de->hien_dap_an)
@foreach($rows as $q)<article class="panel result-row"><div class="section-heading"><h3>Câu {{ $loop->iteration }}</h3><span class="tag">{{ $q->diem_dat_duoc }}/{{ $q->diem }} điểm</span></div><p class="preline">{{ $q->noi_dung }}</p><p>Đã chọn: {{ $q->da_chon ?? 'Chưa trả lời' }}</p><p class="text-success">Đáp án đúng: {{ $correctAnswers->get($q->id) }}</p></article>@endforeach
@else <div class="panel">Đề thi này không công bố đáp án chi tiết.</div>@endif
<a class="btn btn-primary" href="{{ route('home') }}">Về danh sách đề thi</a>
@endsection
