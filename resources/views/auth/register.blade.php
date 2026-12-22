@extends('layout')
@section('title','Đăng ký')
@section('content')
<div class="auth-wrap"><section class="panel auth-card"><div class="brand-mark large">Q</div><h1>Tạo tài khoản</h1><p>Bắt đầu quá trình ôn luyện của bạn.</p>
<form method="POST" action="{{ route('register.post') }}" class="stack">@csrf
<label>Họ và tên<input class="form-control" name="ho_ten" value="{{ old('ho_ten') }}" required maxlength="100" autocomplete="name"></label><label>Email<input class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Mật khẩu (tối thiểu 8 ký tự)<input class="form-control" type="password" name="password" minlength="8" required autocomplete="new-password"></label><label>Nhập lại mật khẩu<input class="form-control" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"></label><button class="btn btn-primary full">Đăng ký</button></form>
<p class="text-center mt-3">Đã có tài khoản? <a href="{{ route('login') }}">Đăng nhập</a></p></section></div>
@endsection
