@include('header')
<main class="wrap dashboard">
  <a class="return" href="/">← На главную</a>
  <h1>Личный кабинет</h1>
  <div class="identity"><div><strong>{{ $user->name }}</strong><br>{{ $user->email }}</div>
    <a class="solid" href="/#rooms">Выбрать номер</a>
  </div>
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
