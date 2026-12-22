@extends('layout')
@section('title','Tổng quan quản trị')
@section('content')
<div class="section-heading"><div><h1>Tổng quan</h1><p>Theo dõi hoạt động thi trắc nghiệm.</p></div><a class="btn btn-primary" href="{{ route('admin.exam.form') }}">+ Tạo đề thi</a></div>
<div class="stat-grid">@foreach(['users'=>'Thí sinh','exams'=>'Đề thi','questions'=>'Câu hỏi','attempts'=>'Lượt thi'] as $k=>$title)<div class="panel stat"><small>{{ $title }}</small><strong>{{ $stats[$k] }}</strong></div>@endforeach</div>
<div class="panel"><h2>Thống kê theo đề thi</h2><div class="table-wrap"><table class="table"><thead><tr><th>Đề thi</th><th>Lượt đã chốt</th><th>Điểm trung bình</th></tr></thead><tbody>@forelse($byExam as $e)<tr><td>{{ $e->tieu_de }}</td><td>{{ $e->total }}</td><td>{{ $e->avg_score===null?'—':number_format($e->avg_score,2) }}</td></tr>@empty<tr><td colspan="3">Chưa có đề thi.</td></tr>@endforelse</tbody></table></div></div>
<div class="panel mt-3"><h2>Lượt thi gần đây</h2><div class="table-wrap"><table class="table"><thead><tr><th>Người dùng</th><th>Đề</th><th>Trạng thái</th><th>Điểm</th><th></th></tr></thead><tbody>@forelse($recent as $a)<tr><td>{{ $a->ho_ten }}</td><td>{{ $a->tieu_de }}</td><td>{{ ['dang_lam'=>'Đang thi','da_nop'=>'Đã nộp','het_gio'=>'Hết giờ'][$a->trang_thai] }}</td><td>{{ $a->trang_thai==='dang_lam'?'—':$a->tong_diem }}</td><td><a href="{{ route('admin.attempt.detail',$a->id) }}">Chi tiết</a></td></tr>@empty<tr><td colspan="5">Chưa có lượt thi.</td></tr>@endforelse</tbody></table></div></div>
@endsection
