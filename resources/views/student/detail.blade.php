@extends('layout')
@section('title',$de->tieu_de)
@section('content')
<a class="back" href="{{ route('home') }}">← Danh sách đề thi</a>
<div class="detail-grid"><section class="panel"><span class="tag">{{ $de->ten_mon }} · {{ $de->ten_chu_de }}</span><h1 class="mt-3">{{ $de->tieu_de }}</h1><div class="metrics"><div><small>Số câu</small><strong>{{ $count }}</strong></div><div><small>Thời gian</small><strong>{{ $de->thoi_gian_phut }} phút</strong></div><div><small>Điểm tối đa</small><strong>{{ number_format($max,2,',','.') }}</strong></div></div><h2>Hướng dẫn</h2><p class="preline">{{ $de->huong_dan ?: 'Chọn một phương án đúng cho mỗi câu hỏi. Đáp án được lưu tự động trong quá trình làm bài.' }}</p><ul><li>Thời gian bắt đầu tính khi bạn mở lượt thi.</li><li>Nếu mất kết nối, bài đã lưu được giữ lại; đáp án chưa đồng bộ chỉ được nhận trước hạn.</li><li>Khi hết giờ, hệ thống chốt bài theo dữ liệu đã nhận.</li></ul></section>
<aside class="panel"><h2>Sẵn sàng làm bài?</h2><p>Kiểm tra kết nối mạng trước khi bắt đầu.</p>@auth<form method="POST" action="{{ route('exam.start',$de->id) }}">@csrf<button class="btn btn-primary full" @disabled($count===0)>Bắt đầu / tiếp tục thi</button></form>@else<a class="btn btn-primary full" href="{{ route('login') }}">Đăng nhập để làm bài</a>@endauth</aside></div>
@endsection
