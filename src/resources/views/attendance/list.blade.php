@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-list.css') }}">
@endsection

@section('content')
<div class="attendance-container">
    <h1 class="title">勤怠一覧</h1>
@if ($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

    <div class="month-nav">
        <a href="{{ route('attendance.list', ['month' => $prevMonth]) }}">← 前月</a>
        <span class="month">📅 {{ $date->format('Y/m') }}</span>
        <a href="{{ route('attendance.list', ['month' => $nextMonth]) }}">翌月 →</a>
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
                    <td>{{ $day['break_time'] }}</td>
                    <td>{{ $day['total_time'] }}</td>
                    <td>
                        <a href="{{ route('attendance.detail', ['id' => $day['detail_id']]) }}" class="detail-button">詳細</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

