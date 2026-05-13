@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-list.css') }}">
@endsection

@section('content')
<div class="attendance-container">
    <h1 class="title">{{ $user->name }}さんの勤怠</h1>
    <div class="month-nav">
        <a href="{{ route('staff.attendance', ['id' => $user->id, 'month' => $prevMonth]) }}">← 前月</a>
        <span class="month">📅 {{ $date->format('Y/m') }}</span>
        <a href="{{ route('staff.attendance', ['id' => $user->id, 'month' => $nextMonth]) }}">翌月 →</a>
    </div>
    <div class="table-card">
        <table class="attendance-table">
            <thead>
                <tr>
                    <th>日付</th>
                    <th>出勤</th>
                    <th>退勤</th>
                    <th>休憩</th>
                    <th>合計</th>
                    <th>詳細</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dates as $day)
                <tr>
                    <td>{{ $day['date']->isoFormat('MM/DD (ddd)') }}</td>
                    <td>{{ $day['clock_in'] }}</td>
                    <td>{{ $day['clock_out'] }}</td>
                    <td>{{ $day['break_time']}}</td>
                    <td>{{ $day['total_time']}}</td>
                    <td>
                        <form action="{{ route('admin.attendance.detail', ['id' => $day['detail_id']]) }}" method="GET">
                            {{-- 打刻情報がなしの場合、user_idも送る --}}
                            @if(empty($day['day']))
                                <input type="hidden" name="user_id" value="{{ $day['user_id'] }}">
                            @endif
                            <button type="submit" class="detail-button">詳細</button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="csv-button-container">
        <a href="{{ route('staff.export', ['id' => $user->id, 'month' => $date->format('Y-m')]) }}" class="csv-button">CSV出力</a>
    </div>
</div>
@endsection

