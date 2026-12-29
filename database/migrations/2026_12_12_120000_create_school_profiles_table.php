<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_profiles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('npsn', 30)->nullable()->index();
            $table->string('ministry', 50)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('village', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('province', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('headmaster_name', 150)->nullable();
            $table->string('headmaster_nip', 30)->nullable();
            $table->string('timezone', 50)->default('Asia/Jakarta');
            $table->string('motto', 150)->nullable();
            $table->string('logo', 150)->nullable();
            $table->string('favicon', 150)->nullable();
            $table->string('letterhead', 150)->nullable();
            $table->string('signature', 150)->nullable();
            $table->string('stamp', 150)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_profiles');
    }
};
