@extends('layouts.app')
@section('title', 'Вход — Чудо Обувь')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Вход в систему</div>
            <div class="card-body">
                <form method="POST" action="{{ route('login.post') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Логин, телефон или Email</label>
                        <input type="text" name="identifier" value="{{ old('identifier') }}" class="form-control" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Пароль</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3 form-check">
                        <input type="checkbox" name="remember" class="form-check-input" id="remember">
                        <label class="form-check-label" for="remember">Запомнить меня</label>
                    </div>
                    <div class="d-flex justify-content-between align-items-center">
                        <button type="submit" class="btn btn-primary">Войти</button>
                        <a href="{{ route('password.request') }}" class="small">Забыли пароль?</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
