@extends('layout')
@section('title','Tài khoản')
@section('content')
<section class="panel narrow"><h1>Tài khoản của tôi</h1><form class="stack" method="POST" action="{{ route('profile.update') }}">@csrf<label>Họ tên<input name="ho_ten" class="form-control" required value="{{ old('ho_ten',$user->ho_ten) }}"></label><label>Email<input type="email" name="email" class="form-control" required value="{{ old('email',$user->email) }}"></label><h2>Đổi mật khẩu</h2><p>Để trống nếu không muốn đổi.</p><label>Mật khẩu hiện tại<input class="form-control" name="current_password" type="password" autocomplete="current-password"></label><label>Mật khẩu mới<input class="form-control" name="password" type="password" minlength="8" autocomplete="new-password"></label><label>Nhập lại mật khẩu<input class="form-control" name="password_confirmation" type="password" autocomplete="new-password"></label><button class="btn btn-primary">Lưu thay đổi</button></form></section>
@endsection
