@extends('layout')
@section('title','Đang làm bài')
@section('content')
<div id="exam-app" data-attempt="{{ $a->id }}" data-user="{{ auth()->id() }}" data-remaining="{{ $remaining }}" data-save="{{ route('attempt.save',$a->id) }}" data-reconnect="{{ route('attempt.reconnect',$a->id) }}" data-heartbeat="{{ route('attempt.heartbeat',$a->id) }}" data-submit="{{ route('attempt.submit',$a->id) }}" data-result="{{ route('attempt.result',$a->id) }}">
<div class="exam-header"><div><span class="tag">Đang làm bài</span><h1>{{ $de->tieu_de }}</h1></div><div class="timer"><small>Thời gian còn lại</small><strong id="timer">--:--</strong></div></div>
<div id="sync-status" class="alert alert-info" role="status" aria-live="polite">Đang kiểm tra trạng thái lưu bài…</div>
<div class="doing-grid"><div>
@foreach($questions as $q)
<article class="panel question" id="question-{{ $q->id }}" data-question="{{ $q->id }}" data-version="{{ $q->phien_ban }}" data-answer="{{ $q->dap_an_id }}">
<div class="section-heading"><h2>Câu {{ $loop->iteration }}</h2><small>{{ $q->diem }} điểm</small></div><p class="question-text preline">{{ $q->noi_dung }}</p>
@foreach($answers->get($q->id,collect()) as $answer)
<label class="choice"><input type="radio" name="q{{ $q->id }}" value="{{ $answer->id }}" @checked($q->dap_an_id==$answer->id)><span class="letter">{{ chr(65+$loop->index) }}</span><span>{{ $answer->noi_dung }}</span></label>
@endforeach
<button type="button" class="clear-answer btn btn-sm btn-light">Bỏ chọn</button>
</article>
@endforeach
</div>
<aside class="panel exam-side"><h2>Danh sách câu</h2><p><span id="answered">0</span>/{{ $questions->count() }} đã trả lời</p><div class="question-nav">@foreach($questions as $q)<a data-nav="{{ $q->id }}" href="#question-{{ $q->id }}">{{ $loop->iteration }}</a>@endforeach</div><p class="small-note">Đáp án được lưu tự động. Vui lòng không làm bài trên nhiều tab.</p><button id="submit-exam" class="btn btn-primary full" type="button">Nộp bài</button><noscript><p>Vui lòng bật JavaScript để tự động lưu đáp án.</p></noscript></aside>
</div></div>
@endsection
@push('scripts')<script defer src="{{ asset('assets/exam.js') }}"></script>@endpush
