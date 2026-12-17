@include('header')
<main class="wrap dashboard">
  <a class="return" href="/">← На главную</a>
  <h1>Личный кабинет</h1>
  <div class="identity"><div><strong>{{ $user->name }}</strong><br>{{ $user->email }}<br>{{ $user->phone }}</div>
    <a class="solid" href="/#rooms">Выбрать номер</a>
  </div>
  @if (session('notice'))<p role="status">{{ session('notice') }}</p>@endif
  @if (isset($errors) && $errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
  <details><summary>Изменить профиль</summary>
  <form method="post" action="/account/profile" class="edit">@csrf
    <label>Имя<input class="form-control" name="name" required minlength="2" maxlength="60" value="{{ $user->name }}"></label>
    <label>Телефон<input class="form-control" type="tel" name="phone" required maxlength="25" value="{{ $user->phone }}"></label>
    <label>Почта<input class="form-control" type="email" name="email" required maxlength="150" value="{{ $user->email }}"></label>
    <label>Текущий пароль для смены почты<input class="form-control" type="password" name="current_password" autocomplete="current-password"></label>
    <button class="solid">Сохранить</button>
  </form></details>
  <h2>Мои бронирования</h2>
  <p id="notice" role="status"></p>
  @forelse ($bookings as $b)
    @if ((string) request('booked') === (string) $b->id && $b->status === 'Новая')
      <p role="status">Заявка №{{ $b->id }} принята.</p>
    @endif
    <article class="reservation">
      <div class="roomphoto r{{ $b->room }}" role="img" aria-label="{{ $b->title }}"></div>
      <div class="info">
        <small>Бронь №{{ $b->id }} · {{ $b->status }}</small>
        <h3>{{ $b->title }}</h3>
        <p>{{ date('d.m.Y', strtotime($b->arrival)) }} — {{ date('d.m.Y', strtotime($b->departure)) }}
          · Гостей: {{ $b->guests }} · <b>{{ number_format($b->total,0,',',' ') }} ₽</b></p>
        @foreach ($b->extras as $extra)
          <div>{{ $extra->title }} · {{ $extra->price }} ₽</div>
        @endforeach
        @if ($b->status === 'Завершена')
          @if ($b->review)
            <p>Отзыв {{ ['pending'=>'на проверке','approved'=>'опубликован','rejected'=>'скрыт'][$b->review] }}</p>
          @else
            <details><summary>Оставить отзыв</summary>
              <form action="/account/review" method="post" class="edit">@csrf
                <input type="hidden" name="booking_id" value="{{ $b->id }}">
                <label>Оценка<select name="rating" required><option value="">Выберите</option>
                @foreach ([5,4,3,2,1] as $n)<option value="{{ $n }}">{{ $n }} из 5</option>@endforeach</select></label>
                <label>Впечатления<textarea class="form-control" rows="4" name="body" minlength="5" maxlength="1000" required></textarea></label>
                <label><input type="checkbox" name="publish" required> Разрешаю публикацию текста и оценки без имени</label>
                <button class="solid">Отправить отзыв</button>
              </form>
            </details>
          @endif
        @endif
        <details><summary>История бронирования</summary>
          @foreach ($b->history as $event)
            <div>{{ $event->at }} · {{ $event->status }}</div>
          @endforeach
        </details>
        @if (in_array('Отменена', $b->options))
          <button class="cancel" data-id="{{ $b->id }}">Отменить бронь</button>
        @endif
      </div>
    </article>
  @empty
    <p>У вас пока нет бронирований. <a href="/#rooms">Посмотреть номера</a></p>
  @endforelse
</main>
</body></html>
