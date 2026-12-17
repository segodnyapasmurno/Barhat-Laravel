<?php
namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class Hotel
{
    private const NEXT = [
        'Новая'=>['Подтверждена','Отменена'], 'Подтверждена'=>['Заселение','Отменена'],
        'Заселение'=>['Завершена'], 'Завершена'=>[], 'Отменена'=>[]
    ];

    private function logEvent(string $action, ?int $uid=null)
    {
        DB::table('logs')->insert(['uid'=>$uid??Auth::id(),'ip'=>request()->ip(),'action'=>$action,'at'=>now('Asia/Omsk')]);
    }

    public function state()
    {
        return ['today'=>now('Asia/Omsk')->toDateString(),
            'user'=>Auth::user()?->only(['name','email','role']),
            'extras'=>DB::table('extras')->orderBy('id')->get(),
            'reviews'=>DB::table('reviews as v')->join('bookings as b','v.booking_id','=','b.id')
                ->join('rooms as r','b.room','=','r.id')->where('v.status','approved')
                ->orderByDesc('v.id')->limit(30)->get(['r.title','v.body','v.rating']),
            'rooms'=>DB::table('rooms')->orderBy('capacity')->orderBy('price')->get()];
    }

    private function guestData(Request $request): array
    {
        $data = $request->validate([
            'name'=>'required|string|min:2|max:60',
            'phone'=>['required','string','max:25','regex:/^[+0-9() -]+$/']
        ],['name.*'=>'Введите имя от 2 до 60 символов.','phone.*'=>'Проверьте номер телефона.']);
        $digits = preg_replace('/\D/','',$data['phone']);
        if (!preg_match('/^[78]\d{10}$/',$digits)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['phone'=>'Введите российский номер с +7 или 8 и десятью цифрами.']);
        }
        $data['phone'] = '+7'.substr($digits,1);
        return $data;
    }

    // Не выбрасываем исключение внутри транзакции при неверном пароле:
    // иначе MySQL откатит счётчик попыток.
    private function authenticate(string $email,string $password)
    {
        $result = DB::transaction(function () use ($email,$password) {
            $user = User::where('email',$email)->lockForUpdate()->first();
            if (!$user) return null;
            if ($user->locked_until && now()->lt($user->locked_until)) return false;
            if ($user->locked_until) {
                $user->failed_attempts = 0;
                $user->locked_until = null;
            }
            if (!Hash::check($password,$user->password)) {
                $user->failed_attempts = (int) $user->failed_attempts + 1;
                if ($user->failed_attempts >= 5) $user->locked_until = now()->addMinutes(5);
                $user->save();
                return $user->locked_until ? false : null;
            }
            $user->failed_attempts = 0;
            $user->locked_until = null;
            $user->save();
            return $user;
        });
        if (!$result) {
            $blocked = $result === false;
            $this->logEvent($blocked?'Вход заблокирован':'Ошибка входа',User::where('email',$email)->value('id'));
            abort($blocked?423:401,$blocked?'Вход временно заблокирован. Повторите через 5 минут.':'Неверная почта или пароль');
        }
        return $result;
    }

    public function access(Request $request, string $mode)
    {
        $request->validate(['email'=>'required|email|max:150','password'=>'required|string']);
        abort_if(strlen($request->password)>72,422,'Пароль длиннее 72 байт');
        $email = strtolower($request->email);
        if ($mode === 'login') {
            $user = $this->authenticate($email,$request->password);
        } else {
            $data = $this->guestData($request);
            $request->validate(['password'=>'min:8|confirmed','consent'=>'accepted'],[
                'password.confirmed'=>'Пароли не совпадают.','password.min'=>'Нужно минимум 8 символов.',
                'consent.accepted'=>'Ознакомьтесь с политикой обработки данных.']);
            abort_if(User::where('email',$email)->exists(),422,'Эта почта уже зарегистрирована');
            $user = new User();
            $user->email = $email;
            $user->name = $data['name'];
            $user->phone = $data['phone'];
            $user->role = 'client';
            $user->password = Hash::make($request->password);
            $user->save();
            $this->logEvent('Регистрация',$user->id);
        }
        Auth::login($user);
        $request->session()->regenerate();
        $this->logEvent('Вход');
        return ['token'=>csrf_token()];
    }

    public function profile(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->role === 'client',403);
        $data = $this->guestData($request);
        $request->validate(['email'=>'required|email|max:150|unique:users,email,'.$user->id],
            ['email.*'=>'Проверьте адрес почты. Возможно, он уже занят.']);
        if ($user->email !== strtolower($request->email)) {
            $request->validate(['current_password'=>'required|current_password'],['current_password.*'=>'Чтобы сменить почту, укажите текущий пароль.']);
        }
        $user->name = $data['name'];
        $user->phone = $data['phone'];
        $user->email = strtolower($request->email);
        $user->save();
        $this->logEvent('Изменение профиля');
        return redirect('/account')->with('notice','Данные сохранены.');
    }

    public function callback(Request $request)
    {
        $data = $this->guestData($request);
        $request->validate(['consent'=>'accepted']);
        $id = DB::table('callbacks')->insertGetId($data+['requested_at'=>now('Asia/Omsk')]);
        $this->logEvent("Запрос звонка №$id");
        return ['id'=>$id];
    }

    public function review(Request $request)
    {
        $data = $request->validate(['booking_id'=>'required|integer','rating'=>'required|integer|between:1,5',
            'body'=>'required|string|min:5|max:1000','publish'=>'accepted'],['body.*'=>'Напишите от 5 до 1000 символов.']);
        DB::transaction(function () use ($data) {
            $b = DB::table('bookings')->lockForUpdate()->find($data['booking_id']);
            abort_unless($b && $b->uid===Auth::id() && $b->status==='Завершена',403);
            abort_if(DB::table('reviews')->where('booking_id',$b->id)->exists(),409,'Отзыв уже отправлен');
            unset($data['publish']);
            DB::table('reviews')->insert($data+['submitted_at'=>now('Asia/Omsk')]);
            $this->logEvent("Отзыв о брони №$b->id");
        });
        return redirect('/account')->with('notice','Спасибо! Отзыв отправлен на проверку.');
    }

    public function manage(Request $request)
    {
        abort_unless(Auth::user()->role==='admin',403);
        $request->validate(['id'=>'required|integer','action'=>'required|in:done,approved,rejected']);
        $id = $request->id;
        if ($request->action==='done') {
            $ok = DB::table('callbacks')->where('id',$id)->whereNull('completed_at')->update(['completed_at'=>now('Asia/Omsk')]);
            $event = "Звонок №$id обработан";
        } else {
            $ok = DB::table('reviews')->where('id',$id)->update(['status'=>$request->action]);
            $event = "Отзыв №$id ".($request->action==='approved'?'опубликован':'скрыт');
        }
        abort_unless($ok,409,'Обновите страницу');
        $this->logEvent($event);
        return ['ok'=>true];
    }

    public function room(int $id)
    {
        $room = DB::table('rooms')->find($id);
        abort_unless($room,404);
        return view('room',compact('room'));
    }

    public function logout(Request $request)
    {
        $this->logEvent('Выход');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return $request->expectsJson() ? response()->json([]) : redirect('/');
    }

    private function dates(Request $request)
    {
        $data = $request->validate(['arrival'=>'required|date_format:Y-m-d',
            'departure'=>'required|date_format:Y-m-d|after:arrival','guests'=>'required|integer|between:1,3']);
        $nights = (strtotime($data['departure']) - strtotime($data['arrival'])) / 86400;
        abort_if($data['arrival'] < now('Asia/Omsk')->toDateString() || $nights > 30,422,
            'Выберите от 1 до 30 ночей, начиная с сегодняшнего дня');
        return $nights;
    }

    private function occupied(Request $request)
    {
        return DB::table('bookings')->whereNotIn('status',['Отменена','Завершена'])
            ->where('arrival','<',$request->departure)->where('departure','>',$request->arrival);
    }

    public function search(Request $request)
    {
        $this->dates($request);
        return DB::table('rooms')->where('capacity','>=',$request->guests)
            ->whereNotIn('id',$this->occupied($request)->select('room'))->orderBy('price')->get();
    }

    public function book(Request $request)
    {
        abort_unless(Auth::user()->role === 'client',403);
        $request->validate(['room'=>'required|integer','extras'=>'sometimes|array|max:3',
            'extras.*'=>'integer|distinct|exists:extras,id']);
        $nights = $this->dates($request);
        return DB::transaction(function () use ($request,$nights) {
            // Блокируем номер до конца записи, чтобы две заявки не заняли одни даты.
            $room = DB::table('rooms')->lockForUpdate()->find($request->room);
            abort_if(!$room || $room->capacity < $request->guests ||
                $this->occupied($request)->where('room',$room->id)->exists(),409,'Номер недоступен на эти даты');
            $extras = DB::table('extras')->whereIn('id',$request->input('extras',[]))->get();
            $id = DB::table('bookings')->insertGetId([
                'uid'=>Auth::id(),'room'=>$room->id,'guests'=>$request->guests,
                'arrival'=>$request->arrival,'departure'=>$request->departure,
                'total'=>$nights * $room->price + $extras->sum('price'),'status'=>'Новая']);
            foreach ($extras as $extra) {
                DB::table('booking_extras')->insert(['booking_id'=>$id,'extra_id'=>$extra->id,'price'=>$extra->price]);
            }
            $this->record($id,'Новая');
            return ['id'=>$id];
        });
    }

    private function record($id,$status)
    {
        DB::table('history')->insert(['bid'=>$id,'status'=>$status,'at'=>now('Asia/Omsk')]);
        $this->logEvent("Бронь №$id — $status");
    }

    public function change(Request $request)
    {
        $request->validate(['id'=>'required|integer','status'=>'required|string']);
        DB::transaction(function () use ($request) {
            $b = DB::table('bookings')->lockForUpdate()->find($request->id);
            abort_unless($b,404);
            if ($request->is('api/admin/status')) {
                abort_unless(Auth::user()->role === 'admin',403);
            } else {
                abort_unless($b->uid === Auth::id() && $request->status === 'Отменена',403);
            }
            abort_unless(in_array($request->status,self::NEXT[$b->status],true),409,'Обновите список броней');
            DB::table('bookings')->where('id',$b->id)->update(['status'=>$request->status]);
            $this->record($b->id,$request->status);
        });
        return response()->json([]);
    }

    private function bookings(bool $admin)
    {
        $query = DB::table('bookings as b')->join('rooms as r','r.id','=','b.room')
            ->join('users as u','u.id','=','b.uid')->select('b.*','r.title','u.name','u.email','u.phone');
        if (!$admin) $query->where('b.uid',Auth::id());
        $rows = $query->orderByDesc('b.id')->get();
        $history = DB::table('history')->whereIn('bid',$rows->pluck('id'))->orderBy('id')->get()->groupBy('bid');
        $extras = DB::table('booking_extras as be')->join('extras as e','be.extra_id','=','e.id')
            ->whereIn('booking_id',$rows->pluck('id'))->get(['booking_id','title','be.price'])->groupBy('booking_id');
        $reviews = DB::table('reviews')->whereIn('booking_id',$rows->pluck('id'))->pluck('status','booking_id');
        foreach ($rows as $b) {
            $b->extras = $extras->get($b->id,collect());
            $b->review = $reviews->get($b->id);
            $b->history = $history->get($b->id,collect());
            $b->options = self::NEXT[$b->status];
        }
        return $rows;
    }

    public function account()
    {
        if (Auth::user()->role === 'admin') return redirect('/#admin');
        return response()->view('account',['user'=>Auth::user(),'bookings'=>$this->bookings(false)])
            ->header('Cache-Control','private, no-store');
    }

    public function admin()
    {
        abort_unless(Auth::user()->role === 'admin',403);
        return ['bookings'=>$this->bookings(true),
            'users'=>DB::table('users')->get(['name','email','phone','role']),
            'callbacks'=>DB::table('callbacks')->orderByRaw('completed_at IS NULL DESC')->orderByDesc('id')->get(),
            'reviews'=>DB::table('reviews')->orderByDesc('id')->get(),
            'logs'=>DB::table('logs')->leftJoin('users','users.id','=','logs.uid')
                ->orderByDesc('logs.id')->limit(200)->get(['at','action','email','ip'])];
    }
}
