<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('client');
            $t->string('recovery', 64)->nullable();
        });
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->unsignedInteger('price');
            $t->unsignedTinyInteger('capacity');
        });
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('uid')->constrained('users');
            $t->foreignId('room')->constrained('rooms');
            $t->date('arrival');
            $t->date('departure');
            $t->unsignedTinyInteger('guests');
            $t->unsignedInteger('total');
            $t->string('status');
            $t->index(['room','arrival','departure']);
        });
        Schema::create('history', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bid')->constrained('bookings');
            $t->string('status');
            $t->dateTime('at');
        });
        Schema::create('logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('uid')->nullable()->constrained('users');
            $t->string('action');
            $t->dateTime('at');
        });
        DB::table('users')->insert(['name'=>'Администратор','role'=>'admin',
            'email'=>'admin@barhat.test','password'=>base64_decode(env('ADMIN_HASH_B64'))]);
        foreach ([[1,'Стандарт',3200,2],[2,'Комфорт',4600,2],[3,'Люкс',6900,3],
                  [4,'Соло',2200,1],[5,'Кабинет',2800,1],[6,'Трио',5400,3]] as [$id,$title,$price,$capacity]) {
            DB::table('rooms')->insert(compact('id','title','price','capacity'));
        }
    }
    public function down(): void
    {
        foreach (['logs','history','bookings','rooms'] as $table) Schema::dropIfExists($table);
        DB::table('users')->where('role','admin')->delete();
        Schema::table('users',fn(Blueprint $t) => $t->dropColumn(['role','recovery']));
    }
};
