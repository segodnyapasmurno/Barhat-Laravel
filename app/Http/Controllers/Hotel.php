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

    private function logEvent(string $action)
    {
        DB::table('logs')->insert(['uid'=>Auth::id(),'action'=>$action,'at'=>now('Asia/Omsk')]);
    }

    public function state()
    {
        return ['today'=>now('Asia/Omsk')->toDateString(),
            'user'=>Auth::user()?->only(['name','email','role']),
            'rooms'=>DB::table('rooms')->orderBy('capacity')->orderBy('price')->get()];
    }

    public function access(Request $request, string $mode)
    {
        $request->validate(['email'=>'required|email|max:150','password'=>'required|string|min:8']);
        abort_if(strlen($request->password)>72,422,'Пароль длиннее 72 байт');
        $email = strtolower($request->email);
        $code = null;
        if ($mode === 'login') {
            if (!Auth::attempt(['email'=>$email,'password'=>$request->password])) {
                $this->logEvent('Ошибка входа');
                abort(401,'Неверная почта или пароль');
            }
        } else {
            $code = bin2hex(random_bytes(12));
            $user = DB::transaction(function () use ($request,$mode,$email,$code) {
                if ($mode === 'register') {
                    $request->validate(['name'=>'required|string|min:2|max:60']);
                    abort_if(User::where('email',$email)->exists(),422,'Эта почта уже зарегистрирована');
                    $user = new User();
                    $user->email = $email;
                    $user->name = $request->name;
                    $user->role = 'client';
                } else {
                    $user = User::where('email',$email)->lockForUpdate()->first();
                    abort_unless($user && $user->recovery && is_string($request->code)
                        && hash_equals($user->recovery,hash('sha256',$request->code)),422,'Неверная почта или код');
                    DB::table('sessions')->where('user_id',$user->id)->delete();
                }
                $user->password = Hash::make($request->password);
                $user->recovery = hash('sha256',$code);
                $user->save();
                return $user;
            });
            Auth::login($user);
            $this->logEvent($mode === 'register' ? 'Регистрация' : 'Пароль изменён');
        }
        $request->session()->regenerate();
        $this->logEvent('Вход');
        return ['code'=>$code,'token'=>csrf_token()];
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
        $request->validate(['room'=>'required|integer']);
        $nights = $this->dates($request);
        return DB::transaction(function () use ($request,$nights) {
            // Блокируем номер до конца записи, чтобы две заявки не заняли одни даты.
            $room = DB::table('rooms')->lockForUpdate()->find($request->room);
            abort_if(!$room || $room->capacity < $request->guests ||
                $this->occupied($request)->where('room',$room->id)->exists(),409,'Номер недоступен на эти даты');
            $id = DB::table('bookings')->insertGetId([
                'uid'=>Auth::id(),'room'=>$room->id,'guests'=>$request->guests,
                'arrival'=>$request->arrival,'departure'=>$request->departure,
                'total'=>$nights * $room->price,'status'=>'Новая']);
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
            ->join('users as u','u.id','=','b.uid')->select('b.*','r.title','u.name','u.email');
        if (!$admin) $query->where('b.uid',Auth::id());
        $rows = $query->orderByDesc('b.id')->get();
        $history = DB::table('history')->whereIn('bid',$rows->pluck('id'))->orderBy('id')->get()->groupBy('bid');
        foreach ($rows as $b) {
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
            'users'=>DB::table('users')->get(['name','email','role']),
            'logs'=>DB::table('logs')->leftJoin('users','users.id','=','logs.uid')
                ->orderByDesc('logs.id')->limit(200)->get(['at','action','email'])];
    }
}
