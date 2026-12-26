@extends('layout')
@section('title','Môn học và chủ đề')
@section('content')
<h1>Môn học và chủ đề</h1>
@if(auth()->user()->isAdmin())
<div class="panel"><h2>Môn học</h2>
<form class="inline-form" method="POST" action="{{ route('admin.subject.save') }}">@csrf<input class="form-control" aria-label="Tên môn học mới" name="ten_mon" required placeholder="Tên môn học mới"><button class="btn btn-primary">+ Thêm môn</button></form>
@forelse($subjects as $s)<div class="list-row"><form method="POST" action="{{ route('admin.subject.save',$s->id) }}" class="inline-form grow">@csrf<input class="form-control" aria-label="Tên môn học" name="ten_mon" required value="{{ $s->ten_mon }}"><button class="btn btn-outline-primary btn-sm">Lưu</button></form><form method="POST" action="{{ route('admin.subject.delete',$s->id) }}" data-confirm="Xóa môn học này?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Xóa</button></form></div>@empty<p>Chưa có môn học.</p>@endforelse</div>
<div class="panel mt-3"><h2>Chủ đề</h2><form method="POST" action="{{ route('admin.topic.save') }}" class="inline-form">@csrf<select aria-label="Môn học" class="form-select" name="mon_hoc_id" required><option value="">Chọn môn</option>@foreach($subjects as $s)<option value="{{ $s->id }}">{{ $s->ten_mon }}</option>@endforeach</select><input class="form-control" aria-label="Tên chủ đề mới" name="ten_chu_de" placeholder="Tên chủ đề mới" required><button class="btn btn-primary">+ Thêm</button></form>
@forelse($topics as $c)<div class="list-row"><form method="POST" action="{{ route('admin.topic.save',$c->id) }}" class="inline-form grow">@csrf<select class="form-select" name="mon_hoc_id" aria-label="Môn học">@foreach($subjects as $s)<option value="{{ $s->id }}" @selected($c->mon_hoc_id==$s->id)>{{ $s->ten_mon }}</option>@endforeach</select><input class="form-control" aria-label="Tên chủ đề" name="ten_chu_de" value="{{ $c->ten_chu_de }}" required><button class="btn btn-outline-primary btn-sm">Lưu</button></form><form method="POST" action="{{ route('admin.topic.delete',$c->id) }}" data-confirm="Xóa chủ đề này?">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm">Xóa</button></form></div>@empty<p>Chưa có chủ đề.</p>@endforelse</div>
@else
<div class="panel"><h2>Môn học</h2>
@forelse($subjects as $s)<div class="list-row">{{ $s->ten_mon }}</div>@empty<p>Chưa có môn học.</p>@endforelse
</div>
<div class="panel mt-3"><h2>Chủ đề</h2>
@forelse($topics as $c)<div class="list-row">{{ $c->ten_mon }} — {{ $c->ten_chu_de }}</div>@empty<p>Chưa có chủ đề.</p>@endforelse
</div>
@endif
@endsection
