<!doctype html>
<html lang="ru">
<head>
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Личный кабинет — Бархат</title>
<link rel="stylesheet" href="/assets/bootstrap.min.css"><link rel="stylesheet" href="/assets/style.css?v=4">
<script defer src="/assets/account.js"></script>
</head>
<body>
<svg width="0" height="0" class="defs" xmlns="http://www.w3.org/2000/svg"><defs>
<symbol id="person" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 7 0 0 1 16 0v2"/></symbol>
<symbol id="people" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3.5"/><path d="M2 20v-1a7 6 0 0 1 14 0v1M16 4a3.5 3.5 0 0 1 0 7m2 3q4 1 4 6"/></symbol>
<symbol id="calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h1m3 0h1m3 0h1M8 17h1m3 0h1"/></symbol>
</defs></svg>
<header><div class="wrap bar">
<a class="brand" href="/#home"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M4 43V23a20 20 0 1 1 40 0v20H4Zm5 0V23a15 15 0 1 1 30 0v20M9 34h30M9 38h30M17 34a7 7 0 0 1 14 0M24 13v11m-9-8 5 9m-10-2 7 5m16-12-5 9m10-2-7 5"/></svg>Бархат</a>
<nav id="links"><a href="/#rooms">Номера</a><a href="/#about">Об отеле</a><a href="/#contacts">Контакты</a></nav>
<form method="post" action="/logout">@csrf
<button id="auth"><svg><use href="#person"/></svg><span>Выйти</span></button></form>
<button id="menu" aria-label="Меню" aria-expanded="false">☰</button>
</div></header>
