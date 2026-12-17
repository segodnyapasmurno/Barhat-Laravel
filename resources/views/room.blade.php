@extends('page')
@section('title', $room->title)
@section('content')
@php
$descriptions = [
  1=>['18 м²','Двуспальная кровать','Уютный номер для двоих. Подойдёт для короткой поездки в Омск.'],
  2=>['26 м²','Кровать king-size','Больше пространства для отдыха вдвоём и широкая кровать.'],
  3=>['42 м²','Спальня и гостиная','Отдельная спальня и место для отдыха в гостиной. Подойдёт для небольшой семьи.'],
  4=>['14 м²','Односпальная кровать','Компактный номер для самостоятельного путешествия.'],
  5=>['17 м²','Односпальная кровать и рабочий стол','Можно поработать за столом у окна и отдохнуть после деловых встреч.'],
  6=>['32 м²','Три отдельные кровати','Номер для друзей или коллег. У каждого гостя своё спальное место.']
];
[$area,$bed,$description] = $descriptions[$room->id];
@endphp
<a href="/#rooms" class="return">← К каталогу</a>
<div class="suite">
<div class="roomphoto r{{ $room->id }}" role="img" aria-label="Номер {{ $room->title }}"></div>
<div>
<small>{{ $area }} · {{ $room->capacity === 1 ? '1 гость' : $room->capacity.' гостя' }}</small>
<h1>{{ $room->title }}</h1><p>{{ $description }}</p>
<ul><li>{{ $bed }}</li><li>Ванная комната, кондиционер и Wi-Fi</li><li>Завтрак с 7:00 до 10:00</li><li>Заезд с 14:00, выезд до 12:00</li></ul>
<h3>{{ number_format($room->price,0,',',' ') }} ₽ за ночь</h3>
<a class="solid" href="/?{{ http_build_query(['room'=>$room->id]+request()->only(['arrival','departure','guests'])) }}#booking">Забронировать</a>
</div></div>
@endsection
