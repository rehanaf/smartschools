<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $table = 'pegawai';

    protected $primaryKey = 'pegawai_id';

    public $timestamps = false;

    protected $fillable = [
        'nip',
        'nama_lengkap',
        'email',
        'password',
        'tempat_lahir',
        'tanggal_lahir',
        'jenis_kelamin',
        'jabatan',
        'wali_kelas',
        'lokasi',
        'telp',
        'alamat',
        'status',
        'active',
    ];

    protected static function booted(): void
    {
        static::deleted(function (Employee $employee): void {
            $employee->homeroomClasses()->update(['homeroom_employee_id' => null]);
            $employee->teachingSchedules()->update(['employee_id' => null]);
        });
    }

    public function teachingSchedules(): HasMany
    {
        return $this->hasMany(TeachingSchedule::class, 'employee_id');
    }

    public function homeroomClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'homeroom_employee_id');
    }
}
