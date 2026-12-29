<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_hours', function (Blueprint $table) {
            $table->id();
            $table->string('day', 10);
            $table->string('type', 10)->default('siswa');
            $table->time('check_in')->nullable();
            $table->time('late_after')->nullable();
            $table->time('check_out')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['day', 'type']);
        });

        Schema::create('school_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('address', 255)->nullable();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->unsignedSmallInteger('radius')->default(75);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 150);
            $table->boolean('is_national')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
        Schema::dropIfExists('school_locations');
        Schema::dropIfExists('school_hours');
    }
};
