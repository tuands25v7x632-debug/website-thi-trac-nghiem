<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title','Thi trắc nghiệm') · QuizLab</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
<link rel="stylesheet" href="{{ asset('assets/style.css') }}">
</head>
<body>
<header class="topbar"><div class="shell navline">
 <a href="{{ route('home') }}" class="brand"><span class="brand-mark">Q</span><span>QuizLab <small>THI TRỰC TUYẾN</small></span></a>
 <nav aria-label="Điều hướng"><a href="{{ route('home') }}" class="{{ request()->routeIs('home','exam.show')?'nav-current':'' }}">Đề thi</a>
 @auth <a href="{{ route('history') }}">Lịch sử</a> @if(auth()->user()->canManage())<a href="{{ route('admin.dashboard') }}">Quản trị</a>@endif @endauth</nav>
 <div class="account">
 @auth <a class="user-link" href="{{ route('profile') }}">{{ auth()->user()->ho_ten }}</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-secondary btn-sm">Đăng xuất</button></form>
 @else <a class="btn btn-outline-secondary btn-sm" href="{{ route('login') }}">Đăng nhập</a><a class="btn btn-primary btn-sm" href="{{ route('register') }}">Đăng ký</a>@endauth
 </div>
</div></header>
<main class="shell main-content">
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert"><strong>Vui lòng kiểm tra lại.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(request()->routeIs('admin.*'))
<div class="admin-grid"><aside class="sidebar"><h2>Quản trị</h2>
@foreach(['dashboard'=>'Tổng quan','subjects'=>'Môn học & chủ đề','questions'=>'Ngân hàng câu hỏi','exams'=>'Đề thi','users'=>'Người dùng','attempts'=>'Lượt thi & thống kê'] as $route=>$label)
@if($route==='users' && !auth()->user()->isAdmin()) @continue @endif
<a class="{{ request()->routeIs('admin.'.$route)||($route==='questions'&&request()->routeIs('admin.question.*'))||($route==='exams'&&request()->routeIs('admin.exam.*'))?'active':'' }}" href="{{ route('admin.'.$route) }}">{{ $label }}</a>@endforeach
</aside><section class="admin-main">
@endif
@yield('content')
@if(request()->routeIs('admin.*'))</section></div>@endif
</main>
<footer class="footer"><div class="shell">QuizLab · Website thi trắc nghiệm trực tuyến <span>Nguyễn Anh Tuấn</span></div></footer>
<script defer src="{{ asset('assets/common.js') }}"></script>
@stack('scripts')
</body>
</html>
