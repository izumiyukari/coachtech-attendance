<!DOCTYPE html>
<html lang="ja">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>CoachtechAttendance</title>
        <link rel="stylesheet" href="{{ asset('css/sanitize.css') }}">
        <link rel="stylesheet" href="{{ asset('css/common.css') }}">
        @yield('css')
    </head>
    <body>

        {{-- ヘッダー表示 --}}
        <header class="header">
            <div class="header__content">
                {{-- ロゴ --}}
                <h1 class="header__logo">
                    <img src="{{ asset('images/COACHTECHヘッダーロゴ.png') }}" alt="COACHTECH" class="logo">
                </h1>

                @unless(View::hasSection('no-nav'))
                    <nav class="header__nav">
                        @auth
                            @if(Auth::user()->isAdmin())
                                {{-- 管理者用ナビ --}}
                                <a href="{{ route('admin.attendance.list') }}" class="header__link">勤怠一覧</a>
                                <a href="{{ route('staff.list') }}" class="header__link">スタッフ一覧</a>
                                <a href="{{ route('request.list') }}" class="header__link">申請一覧</a>
                            @else
                                {{-- 一般ユーザー用ナビ --}}
                                @if(!($isDone ?? false))
                                    <a href="{{ route('attendance.index') }}" class="header__link">勤怠</a>
                                    <a href="{{ route('attendance.list') }}" class="header__link">勤怠一覧</a>
                                    <a href="{{ route('request.list') }}" class="header__link">申請</a>
                                @else
                                    <a href="{{ route('attendance.list') }}" class="header__link">今月の出勤一覧</a>
                                    <a href="{{ route('request.list') }}" class="header__link">申請一覧</a>
                                @endif
                            @endif

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button class="header__link" type="submit">ログアウト</button>
                            </form>
                        @endauth
                    </nav>
                @endunless
            </div>
        </header>

        <main>
            @hasSection('page_title')
                <div class="main--narrow">
                    @yield('page_title')
                    @yield('content')
                </div>
            @else
                <div class="main--full">
                    @yield('content')
                </div>
            @endif
        </main>
        @stack('scripts')
    </body>
</html>