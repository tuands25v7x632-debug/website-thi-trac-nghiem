@extends('layout')
@section('title','Người dùng')
@section('content')
<h1>Quản lý người dùng</h1>
<nav class="actions mb-3" aria-label="Danh sách tài khoản">
 <a class="btn {{ $deleted ? 'btn-light' : 'btn-primary' }} btn-sm" href="{{ route('admin.users') }}">Người dùng</a>
 <a class="btn {{ $deleted ? 'btn-primary' : 'btn-light' }} btn-sm" href="{{ route('admin.users',['deleted'=>1]) }}">Đã xóa</a>
</nav>
<form class="panel inline-form" method="GET" action="{{ route('admin.users') }}">
 @if($deleted)<input type="hidden" name="deleted" value="1">@endif
 <input class="form-control" aria-label="Tìm người dùng" name="q" placeholder="Tên hoặc email" value="{{ request('q') }}">
 <button class="btn btn-primary">Tìm kiếm</button>
</form>
<div class="panel table-wrap mt-3">
 <table class="table">
  <thead><tr><th>Họ tên / Email</th><th>{{ $deleted ? 'Ngày xóa (giờ VN)' : 'Vai trò và trạng thái' }}</th><th>Thao tác</th></tr></thead>
  <tbody>
  @forelse($users as $u)
   <tr>
    <td><strong>{{ $u->ho_ten }}</strong><br><small>{{ $u->email }}</small></td>
    @if($deleted)
     <td>{{ $u->deleted_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
     <td>
      <form method="POST" action="{{ route('admin.user.restore',$u->id) }}"
            data-confirm="Khôi phục tài khoản {{ $u->ho_ten }} ({{ $u->email }}) với vai trò và trạng thái cũ?">
       @csrf
       <button class="btn btn-outline-primary btn-sm" type="submit">Khôi phục</button>
      </form>
     </td>
    @elseif((int)$u->id === (int)auth()->id())
     <td colspan="2"><span class="tag">Tài khoản của bạn</span></td>
    @else
     <td>
      <form id="update-user-{{ $u->id }}" method="POST" action="{{ route('admin.user.update',$u->id) }}" class="inline-form">
       @csrf
       <select class="form-select" name="vai_tro" aria-label="Vai trò của {{ $u->email }}">
        <option value="sinh_vien" @selected($u->vai_tro==='sinh_vien')>Thí sinh</option>
        <option value="giao_vien" @selected($u->vai_tro==='giao_vien')>Giáo viên</option>
        <option value="admin" @selected($u->vai_tro==='admin')>Quản trị</option>
       </select>
       <select class="form-select" name="trang_thai" aria-label="Trạng thái của {{ $u->email }}">
        <option value="hoat_dong" @selected($u->trang_thai==='hoat_dong')>Hoạt động</option>
        <option value="khoa" @selected($u->trang_thai==='khoa')>Bị khóa</option>
       </select>
      </form>
      @if($u->dang_thi)
       <small>Đang thi. Xóa tài khoản sẽ ngắt quyền làm bài.</small>
      @endif
     </td>
     <td>
      <div class="actions">
       <button type="submit" form="update-user-{{ $u->id }}" class="btn btn-outline-primary btn-sm">Lưu</button>
       <form method="POST" action="{{ route('admin.user.delete',$u->id) }}"
             data-confirm="Xóa tài khoản {{ $u->ho_ten }} ({{ $u->email }})? {{ $u->dang_thi ? 'Thí sinh sẽ không thể tiếp tục làm bài. ' : '' }}Lịch sử thi và điểm số vẫn được giữ lại. Bạn có thể khôi phục tài khoản trong mục Đã xóa.">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Xóa tài khoản {{ $u->email }}">Xóa</button>
       </form>
      </div>
     </td>
    @endif
   </tr>
  @empty
   <tr><td colspan="3">Không tìm thấy tài khoản.</td></tr>
  @endforelse
  </tbody>
 </table>
 {{ $users->links() }}
</div>
@endsection
