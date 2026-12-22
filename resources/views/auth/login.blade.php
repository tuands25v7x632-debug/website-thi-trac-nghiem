@extends('layout')
@section('title','Đăng nhập')
@section('content')
<div class="auth-wrap"><section class="panel auth-card"><div class="brand-mark large">Q</div><h1>Chào mừng trở lại</h1><p>Đăng nhập để tiếp tục ôn tập và làm bài.</p>
<form method="POST" action="{{ route('login.post') }}" class="stack">@csrf<label>Email<input class="form-control" type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label><label>Mật khẩu<input class="form-control" type="password" name="password" required autocomplete="current-password"></label><button class="btn btn-primary full">Đăng nhập</button></form>
<p class="text-center mt-3">Chưa có tài khoản? <a href="{{ route('register') }}">Đăng ký</a></p></section></div>
@endsection
