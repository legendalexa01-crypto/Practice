@extends('layouts.app')
@section('title', 'Восстановление пароля')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card shadow-sm">
            <div class="card-header fw-bold">Восстановление пароля</div>
            <div class="card-body">
                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label">Email, указанный в профиле</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Отправить ссылку для сброса</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
