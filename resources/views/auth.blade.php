@extends('page')
@section('title', $register ? 'Регистрация' : 'Вход')
@section('content')
<h1>{{ $register ? 'Регистрация' : 'Вход' }}</h1>
<form class="edit" id="entry" method="post" action="{{ $register ? '/api/register' : '/api/login' }}">
@csrf
@if ($register)
<label>Имя<input class="form-control" name="name" autocomplete="name" required minlength="2" maxlength="60"></label>
<label>Телефон<input class="form-control" type="tel" name="phone" autocomplete="tel" required maxlength="25" placeholder="+7 (___) ___-__-__"></label>
@endif
<label>Электронная почта<input class="form-control" name="email" type="email" autocomplete="email" required maxlength="150"></label>
<label>Пароль<input class="form-control" name="password" type="password" required minlength="8" autocomplete="{{ $register ? 'new-password' : 'current-password' }}"></label>
@if ($register)
<label>Повторите пароль<input class="form-control" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password"></label>
<label><input name="consent" type="checkbox" required> Согласен на <a href="/privacy" target="_blank">обработку данных</a></label>
@endif
<span role="alert" id="problem"></span>
<button class="solid">{{ $register ? 'Зарегистрироваться' : 'Войти' }}</button>
<a href="{{ $register ? '/login' : '/register' }}">{{ $register ? 'Уже есть аккаунт? Войти' : 'Создать аккаунт' }}</a>
</form>
<script src="/assets/entry.js"></script>
@endsection
