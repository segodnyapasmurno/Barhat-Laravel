<?php
// Проверка выполняется внутри контейнера. Тестовые данные откатываются.
use App\Http\Controllers\Hotel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function verifyHotel($ok, $what) {
    if (!$ok) throw new RuntimeException($what);
}
DB::beginTransaction();
try {
    $hotel = new Hotel();
    verifyHotel(DB::connection()->getDriverName() === 'mysql','Нет MySQL');
    verifyHotel(str_contains(view('home')->render(),'Наши номера'),'Главная страница');
    $rooms = $hotel->state()['rooms'];
    verifyHotel($rooms->pluck('capacity')->all() === [1,1,2,2,3,3],'Каталог');
    $password = bin2hex(random_bytes(16));
    $user = User::create(['name'=>'Тест','email'=>bin2hex(random_bytes(12)).'@barhat.test','password'=>bcrypt($password)]);
    Auth::setUser($user->refresh());
    $data = ['arrival'=>'2099-01-01','departure'=>'2099-01-03','guests'=>2,'room'=>1];
    $request = Request::create('/api/book','POST',$data);
    $id = $hotel->book($request)['id'];
    verifyHotel(DB::table('bookings')->find($id)->total === 6400,'Расчёт цены');
    verifyHotel(str_contains($hotel->account()->getContent(),'Бронь №'.$id),'Кабинет');
    try {
        $hotel->book($request);
        throw new RuntimeException('Повторная бронь');
    } catch (HttpException $e) {
        verifyHotel($e->getStatusCode() === 409,'Проверка пересечений');
    }
    $cancel = Request::create('/api/cancel','POST',['id'=>$id,'status'=>'Отменена']);
    $hotel->change($cancel);
    verifyHotel($hotel->search($request)->contains('id',1),'Освобождение номера');
    // Проверяем услуги, отклонение отзыва до выезда и действия администратора.
    $client = Auth::user();
    $admin = User::where('role','admin')->firstOrFail();
    $services = DB::table('extras')->orderBy('id')->take(2)->get();
    verifyHotel($services->count()===2,'Услуги не найдены');
    $full = $hotel->book(Request::create('/api/book','POST',$data+['extras'=>$services->pluck('id')->all(),'total'=>1]))['id'];
    verifyHotel(DB::table('bookings')->find($full)->total === 6400 + $services->sum('price'),'Услуги и итог');
    $review = Request::create('/account/review','POST',['booking_id'=>$full,'rating'=>5,'body'=>'Проверка отзыва','publish'=>'on']);
    try {
        $hotel->review($review);
        throw new RuntimeException('Отзыв до выезда');
    } catch (HttpException $e) { verifyHotel($e->getStatusCode()===403,'Ограничение отзыва'); }
    $call = $hotel->callback(Request::create('/api/callback','POST',['name'=>'Тест','phone'=>'+7 (900) 000-00-00','consent'=>'on']));
    Auth::setUser($admin);
    $hotel->manage(Request::create('/api/admin/manage','POST',['id'=>$call['id'],'action'=>'done']));
    verifyHotel(DB::table('callbacks')->find($call['id'])->completed_at!==null,'Звонок');
    foreach (['Подтверждена','Заселение','Завершена'] as $status) {
        $hotel->change(Request::create('/api/admin/status','POST',['id'=>$full,'status'=>$status]));
    }
    Auth::setUser($client);
    $hotel->review($review);
    $v = DB::table('reviews')->where('booking_id',$full)->first();
    verifyHotel($v->status==='pending','Отзыв без проверки');
    Auth::setUser($admin);
    $hotel->manage(Request::create('/api/admin/manage','POST',['id'=>$v->id,'action'=>'approved']));
    verifyHotel(DB::table('reviews')->find($v->id)->status==='approved','Публикация');
    verifyHotel(count($hotel->admin()['bookings'])>=2,'Панель');
    Auth::setUser($client);
    for ($i=1;$i<=5;$i++) {
        try {
            $hotel->access(Request::create('/api/login','POST',['email'=>$client->email,'password'=>'incorrect-pass']),'login');
            throw new RuntimeException('Неверный пароль принят');
        } catch (HttpException $e) {
            verifyHotel($e->getStatusCode()===($i===5?423:401),'Счётчик входов');
        }
    }
    verifyHotel($client->refresh()->locked_until!==null,'Временная блокировка');
    verifyHotel(str_contains(view('privacy')->render(),'Политика'),'Политика');
    verifyHotel(str_contains(view('auth',['register'=>true])->render(),'password_confirmation'),'Регистрация');
    foreach ($rooms as $r) verifyHotel(str_contains($hotel->room($r->id)->render(),$r->title),'Страница номера');
    echo "OK: guest services, reviews, calls, lockout, room pages\n";
    echo "OK: MySQL, Blade, rooms, account, booking, cancellation\n";
} finally {
    DB::rollBack();
}
