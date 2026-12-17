<!doctype html>
<html lang="ru"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title') — Отель «Бархат»</title>
<link rel="stylesheet" href="/assets/bootstrap.min.css"><link rel="stylesheet" href="/assets/style.css?v=4">
</head><body>
<header><div class="wrap bar"><a href="/" class="brand">Бархат</a>
<a href="/#rooms">Все номера</a><a href="/account">Кабинет</a></div></header>
<main class="wrap dashboard">@yield('content')</main>
<footer><div class="wrap contact"><a href="/#contacts">Контакты</a><a href="/privacy">Обработка данных</a></div></footer>
</body></html>
