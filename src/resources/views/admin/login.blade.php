@extends('layouts.app')

@section('css')
<link rel="stylesheet" href="{{ asset('css/auth.css') }}">
@endsection

@section('no-nav', true)

@section('page_title')
<h2 class="page__title">管理者ログイン</h2>
@endsection

@section('content')
<div class="auth">

    {{-- ログインフォーム --}}
    <form class="auth__form" action="{{ url('/login') }}" method="POST" novalidate>
        @csrf
        <input type="hidden" name="login_type" value="admin">
        @error('login')
            <p class="auth__error">{{ $message }}</p>
        @enderror
        <div class="auth__group">
            <div class="auth__content">
                <label class="auth__label" for="email">メールアドレス</label>
                <input class="auth__input" id="email" name="email" type="email" value="{{ old('email') }}">
                @error('email')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="auth__group">
            <div class="auth__content">
                <label class="auth__label" for="password">パスワード</label>
                <input class="auth__input" id="password" name="password" type="password">
                @error('password')
                    <p class="form-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <button type="submit" class="auth__button">
            管理者ログインする
        </button>
    </form>
</div>
@endsection