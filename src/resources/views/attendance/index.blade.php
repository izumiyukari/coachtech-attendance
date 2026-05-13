@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance.css') }}">
@endsection

@section('content')
<div class="attendance-index-container">

    {{-- ステータス表示 --}}
    <div class="status-container">
        @if (!$attendance)
            <span class="status">勤務外</span>
        @elseif ($attendance->clock_out)
            <span class="status">退勤済</span>
        @elseif ($isResting)
            <span class="status">休憩中</span>
        @else
            <span class="status">出勤中</span>
        @endif
    </div>

    <div class="date">{{ now()->isoFormat('YYYY年M月D日(ddd)') }}</div>
    <div class="time" id="realtime-clock">{{ now()->format('H:i') }}</div>

    <div class="actions">
        @if (!$attendance)
            {{-- 未出勤の場合 --}}
            <form action="{{ route('attendance.clock-in') }}" method="POST">
                @csrf
                <button type="submit" class="attendance__button">出勤</button>
            </form>

        @elseif (!$attendance->clock_out)
            {{-- 出勤中の場合 --}}
            @if (!$isResting)
                <form action="{{ route('attendance.clock-out') }}" method="POST">
                    @csrf
                    <button type="submit" class="attendance__button">退勤</button>
                </form>

                <form action="{{ route('attendance.break-start') }}" method="POST">
                    @csrf
                    <button type="submit" class="break__button">休憩入</button>
                </form>
            @else
                {{-- 休憩中の場合 --}}
                <form action="{{ route('attendance.break-end') }}" method="POST">
                    @csrf
                    <button type="submit" class="break__button">休憩戻</button>
                </form>
            @endif

        @else
            {{-- 退勤済みの場合 --}}
            <div class="finish-message">お疲れ様でした。</div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    // 時計表示更新
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');

        document.getElementById('realtime-clock').textContent = `${hours}:${minutes}`;
    }

    setInterval(updateClock, 60000);
    updateClock();
</script>
@endpush