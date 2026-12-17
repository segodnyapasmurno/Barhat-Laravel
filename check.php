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
    echo "OK: MySQL, Blade, rooms, account, booking, cancellation\n";
} finally {
    DB::rollBack();
}
