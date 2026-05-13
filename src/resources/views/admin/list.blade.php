@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-list.css') }}">
@endsection

@section('content')
<div class="attendance-container">
    <h1 class="title">{{ $date->format('Y年n月j日') }}の勤怠</h1>

    <div class="month-nav">
        <a href="{{ route('admin.attendance.list', ['day' => $prevDay]) }}">← 前日</a>
        <span class="month">📅 {{ $date->format('Y/m/d') }}</span>
        <a href="{{ route('admin.attendance.list', ['day' => $nextDay]) }}">翌日 →</a>
    </div>
    <div class="table-card">
        <table class="attendance-table">
            <thead>
                <tr>
                    <th>名前</th>
                    <th>出勤</th>
                    <th>退勤</th>
                    <th>休憩</th>
                    <th>合計</th>
                    <th>詳細</th>
                </tr>
            </thead>
            <tbody>
                @foreach($attendanceList as $attendance)
                <tr>
                    <td>{{ $attendance['name'] }}</td>
                    <td>{{ $attendance['clock_in'] }}</td>
                    <td>{{ $attendance['clock_out'] }}</td>
                    <td>{{ $attendance['break_time'] }}</td>
                    <td>{{ $attendance['total_time'] }}</td>
                    <td>
                        <a href="{{ route('admin.attendance.detail', ['id' => $attendance['id']]) }}" class="detail-button">詳細</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

