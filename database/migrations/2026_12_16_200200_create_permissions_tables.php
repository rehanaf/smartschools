<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('student_permissions')) {
            Schema::create('student_permissions', function (Blueprint $table) {
                $table->increments('izin_id');
                $table->integer('user_id')->default(0);
                $table->string('nama_lengkap', 80)->nullable();
                $table->date('tanggal');
                $table->date('tanggal_selesai');
                $table->string('files', 100)->nullable();
                $table->string('alasan', 20)->nullable();
                $table->string('keterangan', 150)->nullable();
                $table->time('time');
                $table->date('date');
                $table->enum('status', ['PENDING', 'Y', 'N'])->default('PENDING');
            });
        }

        if (!Schema::hasTable('employee_permissions')) {
            Schema::create('employee_permissions', function (Blueprint $table) {
                $table->increments('izin_id');
                $table->integer('pegawai_id')->default(0);
                $table->string('nama_lengkap', 80)->nullable();
                $table->date('tanggal');
                $table->date('tanggal_selesai');
                $table->string('files', 100)->nullable();
                $table->string('alasan', 50)->nullable();
                $table->string('keterangan', 150)->nullable();
                $table->time('time');
                $table->date('date');
                $table->enum('status', ['PENDING', 'Y', 'N'])->default('PENDING');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_permissions');
        Schema::dropIfExists('student_permissions');
    }
};
