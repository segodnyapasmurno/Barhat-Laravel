<?php
use App\Http\Controllers\Hotel;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home');
Route::view('/privacy','privacy');
Route::get('/rooms/{id}',[Hotel::class,'room'])->whereNumber('id');
Route::post('/account/profile',[Hotel::class,'profile'])->middleware('auth');
Route::post('/account/review',[Hotel::class,'review'])->middleware('auth');
Route::view('/login','auth',['register'=>false])->name('login');
Route::view('/register','auth',['register'=>true]);
Route::get('/account', [Hotel::class,'account'])->middleware('auth');
Route::prefix('api')->controller(Hotel::class)->group(function () {
    Route::get('state','state');
    Route::post('search','search');
    Route::post('callback','callback')->middleware('throttle:5,15');
    Route::post('{mode}','access')->whereIn('mode',['login','register'])->middleware('throttle:10,15');
    Route::middleware('auth')->group(function () {
        Route::post('logout','logout');
        Route::post('book','book');
        Route::post('cancel','change');
        Route::get('admin','admin');
        Route::post('admin/status','change');
        Route::post('admin/manage','manage');
    });
});
Route::post('/logout',[Hotel::class,'logout'])->middleware('auth');
