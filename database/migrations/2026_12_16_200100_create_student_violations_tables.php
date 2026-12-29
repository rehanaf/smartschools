<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('violation_types')) {
            Schema::create('violation_types', function (Blueprint $table) {
                $table->increments('bentuk_pelanggaran_id');
                $table->integer('kategori_pelanggaran_id')->default(0);
                $table->string('violation_types', 150)->nullable();
                $table->string('bobot', 10)->default('0');
            });
        }

        if (!Schema::hasTable('student_violations')) {
            Schema::create('student_violations', function (Blueprint $table) {
                $table->increments('pelanggaran_id');
                $table->integer('pegawai_id')->default(0);
                $table->string('kelas', 50)->nullable();
                $table->integer('user_id')->nullable();
                $table->integer('jenis_pelanggaran')->nullable();
                $table->string('violation_types', 100)->nullable();
                $table->integer('bobot')->nullable();
                $table->date('tanggal');
                $table->time('time');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_violations');
        Schema::dropIfExists('violation_types');
    }
};
