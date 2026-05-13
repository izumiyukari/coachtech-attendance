@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/attendance-list.css') }}">
@endsection

@section('content')
<div class="attendance-container">
    <h1 class="title">申請一覧</h1>

    <div class="tab-area">
        <a href="{{ route('request.list', ['status' => 1]) }}" class="{{ $status == 1 ? 'active' : '' }}">承認待ち</a>
        <a href="{{ route('request.list', ['status' => 2]) }}" class="{{ $status == 2 ? 'active' : '' }}">承認済み</a>
    </div>

    <div class="table-card">
        <table class="attendance-table">
            <thead>
                <tr>
                    <th>状態</th>
                    <th>名前</th>
                    <th>対象日時</th>
                    <th>申請理由</th>
                    <th>申請日時</th>
                    <th>詳細</th>
                </tr>
            </thead>
            <tbody>
                @foreach($requests as $request)
                <tr>
                    <td>{{ $request['status_label'] }}</td>
                    <td>{{ $request['user_name'] }}</td>
                    <td>{{ $request['target_date'] }}</td>
                    <td>{{ $request['note'] }}</td>
                    <td>{{ $request['created_date'] }}</td>
                    <td>
                        @if(Auth::user()->isAdmin())
                            {{-- 管理者の場合は承認画面 --}}
                            <a href="{{ route('request.approve', ['attendance_correct_request_id' => $request['id']]) }}" class="detail-button">詳細</a>
                        @else
                            {{-- 一般ユーザーの場合は詳細画面 --}}
                            <a href="{{ route('attendance.detail', ['id' => $request['id']]) }}" class="detail-button">詳細</a>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

