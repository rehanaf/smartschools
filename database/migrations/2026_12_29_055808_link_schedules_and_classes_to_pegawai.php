<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const REFERENCES = [
        'teaching_schedules' => 'employee_id',
        'classes' => 'homeroom_employee_id',
    ];

    /**
     * Data pegawai yang dipakai aplikasi ada di tabel pegawai, bukan employees.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pegawai')) {
            Schema::create('pegawai', function (Blueprint $table) {
                $table->increments('pegawai_id');
                $table->string('nip', 30);
                $table->string('nama_lengkap', 60)->nullable();
                $table->string('email', 60)->nullable();
                $table->string('password', 100)->nullable();
                $table->string('tempat_lahir', 30)->nullable();
                $table->string('tanggal_lahir', 20)->nullable();
                $table->string('jenis_kelamin', 20)->nullable();
                $table->string('jabatan', 45)->nullable();
                $table->string('wali_kelas', 45)->nullable();
                $table->integer('lokasi')->default(0);
                $table->string('telp', 15)->nullable();
                $table->text('alamat')->nullable();
                $table->dateTime('tanggal_registrasi')->useCurrent();
                $table->dateTime('tanggal_login')->useCurrent();
                $table->enum('status', ['Offline', 'Online'])->default('Offline');
                $table->enum('active', ['Y', 'N'])->default('Y');
            });
        }

        foreach (self::REFERENCES as $table => $column) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign([$column]));
        }

        $this->remap(fn (int $id) => $this->idByNip('employees', 'id', $id, 'pegawai', 'pegawai_id'));
    }

    public function down(): void
    {
        $this->remap(fn (int $id) => $this->idByNip('pegawai', 'pegawai_id', $id, 'employees', 'id'));

        foreach (self::REFERENCES as $table => $column) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->foreign($column)->references('id')->on('employees')->nullOnDelete());
        }
    }

    /**
     * @param  Closure(int): ?int  $newId
     */
    private function remap(Closure $newId): void
    {
        foreach (self::REFERENCES as $table => $column) {
            foreach (DB::table($table)->whereNotNull($column)->pluck($column, 'id') as $rowId => $oldId) {
                DB::table($table)->where('id', $rowId)->update([$column => $newId((int) $oldId)]);
            }
        }
    }

    private function idByNip(string $from, string $fromKey, int $id, string $to, string $toKey): ?int
    {
        $nip = DB::table($from)->where($fromKey, $id)->value('nip');

        return blank($nip) ? null : DB::table($to)->where('nip', $nip)->value($toKey);
    }
};
