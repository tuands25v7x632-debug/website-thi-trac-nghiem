@extends('layout')
@section('title','Người dùng')
@section('content')
<h1>Quản lý người dùng</h1>
<form class="panel inline-form" method="GET">
 <input class="form-control" aria-label="Tìm người dùng" name="q" placeholder="Tên hoặc email" value="{{ request('q') }}">
 <button class="btn btn-primary">Tìm kiếm</button>
</form>
<div class="panel table-wrap mt-3">
 <table class="table">
  <thead><tr><th>Họ tên / Email</th><th>Vai trò và trạng thái</th><th>Thao tác</th></tr></thead>
  <tbody>
  @forelse($users as $u)
   <tr>
    <td><strong>{{ $u->ho_ten }}</strong><br><small>{{ $u->email }}</small></td>
    @if((int)$u->id === (int)auth()->id())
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
      @if($u->co_luot_thi)
       <small id="history-{{ $u->id }}">Đã có lượt thi. Chỉ có thể khóa tài khoản để giữ lịch sử.</small>
      @endif
     </td>
     <td>
      <div class="actions">
       <button type="submit" form="update-user-{{ $u->id }}" class="btn btn-outline-primary btn-sm">Lưu</button>
       @if($u->co_luot_thi)
        <button type="button" disabled aria-describedby="history-{{ $u->id }}" class="btn btn-outline-danger btn-sm">Xóa</button>
       @else
        <form method="POST" action="{{ route('admin.user.delete',$u->id) }}"
              data-confirm="Xóa vĩnh viễn tài khoản {{ $u->ho_ten }} ({{ $u->email }})? Thao tác này không thể hoàn tác.">
         @csrf
         @method('DELETE')
         <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Xóa tài khoản {{ $u->email }}">Xóa</button>
        </form>
       @endif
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
