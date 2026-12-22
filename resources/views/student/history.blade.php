@extends('layout')
@section('title','Lịch sử thi')
@section('content')
<div class="section-heading"><div><h1>Lịch sử làm bài</h1><p>Theo dõi các lượt thi và kết quả của bạn.</p></div><a class="btn btn-primary" href="{{ route('home') }}">Làm đề mới</a></div>
<div class="panel table-wrap"><table class="table"><thead><tr><th>Đề thi</th><th>Bắt đầu (VN)</th><th>Trạng thái</th><th>Điểm</th><th></th></tr></thead><tbody>@forelse($attempts as $a)<tr><td><strong>{{ $a->tieu_de }}</strong></td><td>{{ \Illuminate\Support\Carbon::parse($a->bat_dau_luc)->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td><td><span class="tag">{{ ['dang_lam'=>'Đang thi','da_nop'=>'Đã nộp','het_gio'=>'Hết giờ'][$a->trang_thai] }}</span></td><td>{{ $a->trang_thai==='dang_lam'?'—':$a->tong_diem }}</td><td><a class="btn btn-outline-primary btn-sm" href="{{ route('attempt.show',$a->id) }}">{{ $a->trang_thai==='dang_lam'?'Tiếp tục':'Kết quả' }}</a></td></tr>@empty<tr><td colspan="5">Bạn chưa có lượt thi nào.</td></tr>@endforelse</tbody></table>{{ $attempts->links() }}</div>
@endsection
