<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('barbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->string('specialty')->nullable();
            $table->decimal('commission_rate', 5, 2)->default(40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('barber_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->unique(['barber_id', 'day_of_week']);
        });

        Schema::create('barber_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index(['barber_id', 'day_of_week']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE barbers ADD CONSTRAINT barbers_commission_rate_check CHECK (commission_rate >= 0 AND commission_rate <= 100)');
            DB::statement('ALTER TABLE barber_schedules ADD CONSTRAINT barber_schedules_day_check CHECK (day_of_week BETWEEN 0 AND 6)');
            DB::statement('ALTER TABLE barber_schedules ADD CONSTRAINT barber_schedules_time_check CHECK (start_time < end_time)');
            DB::statement('ALTER TABLE barber_breaks ADD CONSTRAINT barber_breaks_day_check CHECK (day_of_week BETWEEN 0 AND 6)');
            DB::statement('ALTER TABLE barber_breaks ADD CONSTRAINT barber_breaks_time_check CHECK (start_time < end_time)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barber_breaks');
        Schema::dropIfExists('barber_schedules');
        Schema::dropIfExists('barbers');
    }
};
