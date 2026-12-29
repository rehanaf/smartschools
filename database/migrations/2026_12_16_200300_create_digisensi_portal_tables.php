<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('setting')) {
            Schema::create('setting', function (Blueprint $table) {
                $table->increments('setting_id');
                $table->string('nama_sekolah', 150)->nullable();
                $table->string('site_name', 150)->nullable();
            });
        }

        if (!Schema::hasTable('user')) {
            Schema::create('user', function (Blueprint $table) {
                $table->increments('user_id');
                $table->string('nisn', 50)->nullable();
                $table->string('nama_lengkap', 150)->nullable();
                $table->string('kelas', 50)->nullable();
                $table->string('email', 150)->nullable();
                $table->enum('active', ['Y', 'N'])->default('Y');
                $table->string('password', 255)->nullable();
            });
        }

        if (!Schema::hasTable('wali_murid')) {
            Schema::create('wali_murid', function (Blueprint $table) {
                $table->increments('wali_murid_id');
                $table->string('email', 150)->nullable();
                $table->string('nama_lengkap', 150)->nullable();
                $table->string('nisn', 50)->nullable();
                $table->string('password', 255)->nullable();
            });
        }

        if (!Schema::hasTable('absen')) {
            Schema::create('absen', function (Blueprint $table) {
                $table->increments('absen_id');
                $table->integer('user_id')->nullable();
                $table->date('tanggal')->nullable();
                $table->string('absen_in', 20)->nullable();
                $table->string('absen_out', 20)->nullable();
                $table->string('foto_in', 255)->nullable();
                $table->string('foto_out', 255)->nullable();
                $table->string('status_masuk', 50)->nullable();
                $table->string('status_pulang', 50)->nullable();
                $table->string('kehadiran', 50)->nullable();
                $table->string('map_in', 100)->nullable();
                $table->string('map_out', 100)->nullable();
                $table->text('keterangan')->nullable();
            });
        }

        if (!Schema::hasTable('izin')) {
            Schema::create('izin', function (Blueprint $table) {
                $table->increments('izin_id');
                $table->integer('user_id')->nullable();
                $table->date('tanggal')->nullable();
                $table->date('tanggal_selesai')->nullable();
                $table->string('alasan', 100)->nullable();
                $table->text('keterangan')->nullable();
                $table->string('status', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('izin');
        Schema::dropIfExists('absen');
        Schema::dropIfExists('wali_murid');
        Schema::dropIfExists('user');
        Schema::dropIfExists('setting');
    }
};
