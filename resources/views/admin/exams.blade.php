@extends('layout')
@section('title','Quản lý đề thi')
@section('content')
<div class="section-heading"><h1>Quản lý đề thi</h1><a class="btn btn-primary" href="{{ route('admin.exam.form') }}">+ Tạo đề thi</a></div>
<div class="panel table-wrap"><table class="table"><thead><tr><th>Đề thi</th><th>Thời lượng</th><th>Câu</th><th>Lượt</th><th>Trạng thái</th><th>Thao tác</th></tr></thead><tbody>
@forelse($exams as $e)<tr><td><strong>{{ $e->tieu_de }}</strong><br><small>{{ $e->ten_chu_de }}</small></td><td>{{ $e->thoi_gian_phut }} phút</td><td>{{ $e->so_cau }}</td><td>{{ $e->luot }}</td><td><span class="tag">{{ $e->trang_thai==='cong_khai'?'Công bố':'Đang ẩn' }}</span></td><td><div class="actions"><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.exam.form',$e->id) }}">Xem/Sửa</a><form method="POST" action="{{ route('admin.exam.toggle',$e->id) }}">@csrf<button class="btn btn-light btn-sm">{{ $e->trang_thai==='cong_khai'?'Ẩn':'Công bố' }}</button></form>@if(!$e->luot)<form method="POST" action="{{ route('admin.exam.delete',$e->id) }}" data-confirm="Xóa đề thi này?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Xóa</button></form>@endif</div></td></tr>@empty<tr><td colspan="6">Chưa có đề thi.</td></tr>@endforelse</tbody></table>{{ $exams->links() }}</div>
@endsection
