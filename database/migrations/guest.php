<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('phone',25)->nullable();
            $t->unsignedTinyInteger('failed_attempts')->default(0);
            $t->dateTime('locked_until')->nullable();
        });
        Schema::table('logs',fn(Blueprint $t) => $t->ipAddress('ip')->nullable());
        Schema::create('extras',function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->unsignedInteger('price');
        });
        DB::table('extras')->insert([
            ['title'=>'Встреча в аэропорту','price'=>1200],
            ['title'=>'Цветы в номер','price'=>1500],
            ['title'=>'Детская кроватка','price'=>500],
        ]);
        Schema::create('booking_extras',function (Blueprint $t) {
            $t->foreignId('booking_id')->constrained();
            $t->foreignId('extra_id')->constrained();
            $t->unsignedInteger('price');
            $t->primary(['booking_id','extra_id']);
        });
        Schema::create('callbacks',function (Blueprint $t) {
            $t->id();
            $t->string('name',60);
            $t->string('phone',25);
            $t->dateTime('requested_at');
            $t->dateTime('completed_at')->nullable();
        });
        Schema::create('reviews',function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained();
            $t->unsignedTinyInteger('rating');
            $t->text('body');
            $t->string('status')->default('pending');
            $t->dateTime('submitted_at');
        });
    }
    public function down(): void
    {
        foreach (['reviews','callbacks','booking_extras','extras'] as $name) Schema::dropIfExists($name);
        Schema::table('logs',fn(Blueprint $t) => $t->dropColumn('ip'));
        Schema::table('users',fn(Blueprint $t) => $t->dropColumn(['phone','failed_attempts','locked_until']));
    }
};
