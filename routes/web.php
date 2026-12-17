<?php
use App\Http\Controllers\Hotel;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home');
Route::redirect('/login', '/?login=1')->name('login');
Route::get('/account', [Hotel::class,'account'])->middleware('auth');
Route::prefix('api')->controller(Hotel::class)->group(function () {
    Route::get('state','state');
    Route::post('search','search');
    Route::post('{mode}','access')->whereIn('mode',['login','register','reset'])->middleware('throttle:10,15');
    Route::middleware('auth')->group(function () {
        Route::post('logout','logout');
        Route::post('book','book');
        Route::post('cancel','change');
        Route::get('admin','admin');
        Route::post('admin/status','change');
    });
});
Route::post('/logout',[Hotel::class,'logout'])->middleware('auth');
