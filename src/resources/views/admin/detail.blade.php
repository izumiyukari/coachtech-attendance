@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-detail.css') }}">
@endsection

@section('content')
<div class="attendance-container">
    <h1 class="title">勤怠詳細</h1>
    <div class="detail-card">
        <form id="attendance-form" action="{{ route('admin.attendance.update', $routeParam) }}" method="POST">
            @csrf
            @method('PATCH')

            {{-- 更新処理に必要なuser_idを用意 --}}
            <input type="hidden" name="user_id" value="{{ $userId }}">

            {{-- データが未作成（IDがない）時だけ日付で送信する --}}
            @if(!$attendance->id)
                <input type="hidden" name="date" value="{{ $displayDate->format('Y-m-d') }}">
            @endif

            <div class="detail-row">
                <div class="detail-label">名前</div>
                <div class="detail-value">{{ $attendance->user->name }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">日付</div>
                <div class="detail-value">
                    <span class="year">{{ $displayDate->format('Y年') }}</span>
                    <span class="date">{{ $displayDate->format('n月j日') }}</span>
                </div>
            </div>

            {{-- 出勤・退勤 --}}
            <div class="detail-row">
                <div class="detail-label">出勤・退勤</div>
                <div class="detail-content">
                    <div class="detail-note inline-inputs">
                        @if($canEdit)
                            <input type="text" name="clock_in" value="{{ old('clock_in', $viewData['clock_in']) }}">
                            <span class="separator">〜</span>
                            <input type="text" name="clock_out" value="{{ old('clock_out', $viewData['clock_out']) }}">
                        @else
                            <span class="time-text">{{ $viewData['clock_in'] }}</span>
                            <span class="separator">〜</span>
                            <span class="time-text">{{ $viewData['clock_out'] }}</span>
                        @endif
                    </div>
                    @if($canEdit)
                        <div class="error-container">
                            @error('clock_in') <p class="form-error">{{ $message }}</p> @enderror
                            @error('clock_out') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </div>

            {{-- 休憩 --}}
            @foreach($displayBreaks as $i => $break)
                <div class="detail-row">
                    <div class="detail-label">休憩{{ $i > 0 ? $i + 1 : '' }}</div>
                    <div class="detail-content">
                        <div class="detail-note inline-inputs">
                            @if($canEdit)
                                <input type="text" name="breaks[{{ $i }}][start]" value="{{ old("breaks.$i.start", $break['start']) }}">
                                <span class="separator">〜</span>
                                <input type="text" name="breaks[{{ $i }}][end]" value="{{ old("breaks.$i.end", $break['end']) }}">
                            @else
                                <span class="time-text">{{ $break['start'] }}</span>
                                <span class="separator">〜</span>
                                <span class="time-text">{{ $break['end'] }}</span>
                            @endif
                        </div>
                        @if($canEdit && ($errors->has("breaks.$i.start") || $errors->has("breaks.$i.end")))
                            <div class="error-container">
                                <p class="form-error">{{ $errors->first("breaks.$i.start") ?: $errors->first("breaks.$i.end") }}</p>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach

            {{-- 備考 --}}
            <div class="detail-row">
                <div class="detail-label">備考</div>
                <div class="detail-content">
                    <div class="detail-note">
                        @if($canEdit)
                            <textarea name="note">{{ old('note', $viewData['note']) }}</textarea>
                        @else
                            <p class="text-display">{!! $viewData['note'] !!}</p>
                        @endif
                    </div>
                    @if($canEdit)
                        <div class="error-container">
                            @error('note') <p class="form-error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- ボタンエリア --}}
    <div class="button-area">
        @if($viewMode === 'request')
            @if($isPending)
                {{-- 承認待ちの場合（承認ボタン）--}}
                <form action="{{ route('request.approve.handle', ['attendance_correct_request_id' => $latestRequest->id]) }}" method="POST">
                    @csrf
                    <button type="submit" class="submit-button approve-button">承認</button>
                </form>
            @elseif($latestRequest?->status == 2)
                {{-- 承認済みの場合 --}}
                <button type="button" class="submit-button disabled-button" disabled>承認済み</button>
            @endif

        @elseif($viewMode === 'attendance')
            @if($canEdit)
                {{-- 修正可能な場合（即時更新） --}}
                <button type="submit" form="attendance-form" class="submit-button">修正</button>
            @elseif($isPending)
                {{-- 修正待ちの場合 --}}
                <p class="pending-message">*承認待ちのため修正はできません。</p>
            @endif
        @endif
    </div>
</div>
@endsection
