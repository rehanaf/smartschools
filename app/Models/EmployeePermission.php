<?php

namespace App\Models;

use App\Models\Concerns\HasPermissionRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePermission extends Model
{
    use HasPermissionRequest;

    protected $table = 'employee_permissions';

    protected $primaryKey = 'izin_id';

    public $timestamps = false;

    protected $fillable = [
        'pegawai_id',
        'nama_lengkap',
        'tanggal',
        'tanggal_selesai',
        'files',
        'alasan',
        'keterangan',
        'time',
        'date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'tanggal_selesai' => 'date',
            'date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'pegawai_id', 'pegawai_id');
    }
}
