<!doctype html>
<html lang="ru">
<head>
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Бархат — бутик-отель в Омске</title>
<link rel="stylesheet" href="/assets/bootstrap.min.css"><link rel="stylesheet" href="/assets/style.css?v=4">
<script defer src="/assets/app.js?v=4"></script>
</head>
<body>
<svg width="0" height="0" class="defs" xmlns="http://www.w3.org/2000/svg"><defs>
<symbol id="person" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21v-2a8 7 0 0 1 16 0v2"/></symbol>
<symbol id="people" viewBox="0 0 24 24"><circle cx="9" cy="7" r="3.5"/><path d="M2 20v-1a7 6 0 0 1 14 0v1M16 4a3.5 3.5 0 0 1 0 7m2 3q4 1 4 6"/></symbol>
<symbol id="calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h1m3 0h1m3 0h1M8 17h1m3 0h1"/></symbol>
</defs></svg>
<header><div class="wrap bar">
<a class="brand" href="#home"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M4 43V23a20 20 0 1 1 40 0v20H4Zm5 0V23a15 15 0 1 1 30 0v20M9 34h30M9 38h30M17 34a7 7 0 0 1 14 0M24 13v11m-9-8 5 9m-10-2 7 5m16-12-5 9m10-2-7 5"/></svg>Бархат</a>
<nav id="links"><a href="#rooms">Номера</a><a href="#reviews">Отзывы</a><a href="#about">Об отеле</a><a href="#contacts">Контакты</a><a id="cabinet" hidden></a></nav>
<button id="auth"><svg><use href="#person"/></svg><span>Войти</span></button>
<button id="menu" aria-label="Меню" aria-expanded="false">☰</button>
</div></header>
<main id="home">
<div class="hero"><div class="photo"></div><div class="wrap intro">
<div class="eyebrow">Бутик-отель в Омске</div>
<h1>Отель «Бархат»</h1>
<p>Шесть номеров для тех, кто путешествует<br class="wide"> один, вдвоём или втроём.</p>
</div></div>
<div class="wrap">
<form id="search">
<label><svg><use href="#calendar"/></svg><span>Заезд</span><input id="arrival" type="date" required></label>
<label><svg><use href="#calendar"/></svg><span>Выезд</span><input id="departure" type="date" required></label>
<label><svg><use href="#people"/></svg><span>Гости</span><select id="guests"><option value="1">1 гость</option><option value="2" selected>2 гостя</option><option value="3">3 гостя</option></select></label>
<button class="solid">Найти номер <span aria-hidden="true">→</span></button>
</form>
<p id="notice" role="status"></p>
<section id="rooms"><h2>Наши номера</h2><p id="result"></p><div class="row" id="list"></div></section>
<section id="booking" hidden><h2>Бронирование</h2><p id="summary"></p>
<fieldset class="choices"><legend>Дополнительные услуги</legend>
<p>По желанию, один раз за всё проживание</p>
<div id="extras"></div></fieldset><h3 id="total" aria-live="polite"></h3><p>Оплата при заселении. Отменить заявку можно в личном кабинете до заселения.</p><button id="submitBook" class="solid">Подтвердить бронирование</button> <button id="back">Назад к номерам</button><p id="bookError" role="alert"></p></section>
<section id="admin" hidden></section>
<section id="reviews"><h2>Отзывы гостей</h2>
<article class="quotes"><div id="quote" aria-live="polite"></div>
<div id="pager" hidden><button id="prev" aria-label="Предыдущий отзыв">←</button><span id="position"></span><button id="next" aria-label="Следующий отзыв">→</button></div></article>
<p class="hint">После завершения проживания отзыв можно оставить в <a href="/account">личном кабинете</a>.</p></section>
<section id="about"><h2>Об отеле</h2><div class="row"><div class="col-sm-7"><p>«Бархат» — небольшой отель на 6 номеров в Омске. В каждом номере есть собственная ванная комната, кондиционер и бесплатный Wi-Fi. С 7:00 до 10:00 в общей гостиной подаём домашний завтрак.</p></div><div class="col-sm-5"><p>Заезд с 14:00 · Выезд до 12:00<br>Стойка регистрации работает круглосуточно.</p></div></div></section>
</div></main>
<footer id="contacts"><div class="wrap"><h2>Контакты</h2><div class="contact"><span>Омск, ул. Дмитриева 2/1</span><a href="tel:+79967020324">+7 (996) 702-03-24</a><a href="mailto:rizvan2005@demail.com">rizvan2005@demail.com</a><button class="call-link" id="callOpen">Заказать звонок</button></div>
<div class="location">
  <iframe title="Карта проезда — Омск, ул. Дмитриева, 2/1"
    src="https://yandex.ru/map-widget/v1/?text=%D0%9E%D0%BC%D1%81%D0%BA%2C%20%D1%83%D0%BB%D0%B8%D1%86%D0%B0%20%D0%94%D0%BC%D0%B8%D1%82%D1%80%D0%B8%D0%B5%D0%B2%D0%B0%2C%202%2F1&amp;z=17&amp;lang=ru_RU"
    loading="lazy" allowfullscreen></iframe>
  <a href="https://yandex.ru/maps/?text=%D0%9E%D0%BC%D1%81%D0%BA%2C%20%D1%83%D0%BB%D0%B8%D1%86%D0%B0%20%D0%94%D0%BC%D0%B8%D1%82%D1%80%D0%B8%D0%B5%D0%B2%D0%B0%2C%202%2F1&amp;z=17" target="_blank" rel="noopener noreferrer">Открыть в Яндекс Картах ↗</a>
</div>
<p><a href="/privacy">Политика обработки персональных данных ↗</a></p>
<small>Отель Бархат©. Все на собственность принадлежат Ризвану.</small></div></footer>
<button id="quickCall" aria-label="Заказать обратный звонок" title="Заказать обратный звонок">
<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h4l2 5-3 2c1 3 3 5 6 6l2-3 5 2v4c0 2-2 2-3 2C10 20 4 14 3 6c0-2 1-3 2-3Z"/></svg>
</button>
<button id="toTop" type="button" aria-label="Наверх" title="Наверх" hidden>
  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20V4M5 11l7-7 7 7"/></svg>
</button>
<dialog id="callback" aria-labelledby="callTitle">
<button class="dismiss" id="callClose" aria-label="Закрыть">×</button>
<h2 id="callTitle">Обратный звонок</h2>
<form id="callForm">
<label>Имя<input class="form-control" name="name" required minlength="2" maxlength="60" autocomplete="name"></label>
<label>Телефон<input class="form-control" name="phone" type="tel" autocomplete="tel" placeholder="+7 (___) ___-__-__" required maxlength="25"></label>
<label><input name="consent" type="checkbox" required> Согласен на <a href="/privacy" target="_blank">обработку данных</a></label>
<button class="solid">Оставить заявку</button></form><p id="callResult" role="status"></p></dialog>
<dialog id="access" aria-labelledby="heading"><button id="close" aria-label="Закрыть">×</button><h2 id="heading">Вход</h2>
<form id="credentials">
<label id="nameLine">Имя<input class="form-control" name="name" autocomplete="name" minlength="2" maxlength="60"></label>
<label>Электронная почта<input class="form-control" name="email" type="email" autocomplete="email" required maxlength="150"></label>
<label>Пароль<input class="form-control" name="password" type="password" minlength="8" required placeholder="Минимум 8 символов"></label>
<div id="registration" hidden>
<label>Телефон<input class="form-control" name="phone" type="tel" autocomplete="tel" placeholder="+7 (___) ___-__-__" maxlength="25" required disabled></label>
<label>Повторите пароль<input class="form-control" type="password" name="password_confirmation" autocomplete="new-password" minlength="8" required disabled></label>
<label><input name="consent" type="checkbox" required disabled> Согласен на <a href="/privacy" target="_blank">обработку данных</a></label>
</div>
<p id="authError" role="alert"></p><button id="enter" class="solid">Войти</button></form>
<div id="switch"></div>
</dialog></body></html>
