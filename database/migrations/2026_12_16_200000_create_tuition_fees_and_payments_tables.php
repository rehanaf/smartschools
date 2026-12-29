<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('tuition_fees')) {
            Schema::create('tuition_fees', function (Blueprint $table) {
                $table->increments('master_spp_id');
                $table->string('tahun_ajaran', 50)->nullable();
                $table->string('nama_tagihan', 50)->nullable();
                $table->integer('nominal')->default(0);
                $table->enum('status', ['Y', 'N'])->nullable();
            });
        }

        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->increments('pembayaran_id');
                $table->integer('master_spp_id')->nullable();
                $table->integer('admin_id')->default(0);
                $table->integer('user_id')->default(0);
                $table->string('kelas', 50)->nullable();
                $table->integer('bulan')->nullable();
                $table->integer('nominal')->nullable();
                $table->date('tanggal')->nullable();
                $table->time('time')->nullable();
                $table->string('status', 50)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('tuition_fees');
    }
};
